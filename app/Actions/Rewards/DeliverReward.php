<?php

namespace App\Actions\Rewards;

use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\VendorReference;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class DeliverReward
{
    public function execute(int $rewardId): void
    {
        // Resolve first: a misconfigured vendor leaves the reward claimed.
        AirtimeVendors::make();

        $reward = DB::transaction(function () use ($rewardId): ?CustomerReward {
            $reward = CustomerReward::query()->lockForUpdate()->find($rewardId);

            if (! $reward || $reward->status !== CustomerReward::STATUS_CLAIMED) {
                return null;
            }

            $reward->forceFill([
                'status' => CustomerReward::STATUS_DELIVERING,
                'vendor' => $reward->vendor_reference
                    ? ($reward->vendor ?: 'vtpass')
                    : AirtimeVendors::activeName(),
                'vendor_reference' => $reward->vendor_reference
                    ?: VendorReference::make((int) $reward->id),
            ])->save();

            $this->event($reward->id, 'delivery_started', ['reference' => $reward->vendor_reference]);

            return $reward;
        });

        if (! $reward) {
            return;
        }

        try {
            $result = AirtimeVendors::for($reward->vendor)->purchase(
                (string) $reward->vendor_reference,
                (string) $reward->network,
                (string) $reward->phone,
                (string) $reward->reward_amount
            );
        } catch (Throwable $e) {
            Log::warning('Reward vendor call failed; settling later.', ['reward_id' => $reward->id]);
            $result = VendorResult::unknown('Vendor call did not complete.');
        }

        $this->settle($reward->id, $result);
    }

    /** Applies a vendor result to a reward that is delivering or unknown. */
    public function settle(int $rewardId, VendorResult $result): void
    {
        DB::transaction(function () use ($rewardId, $result): void {
            $reward = CustomerReward::query()->lockForUpdate()->find($rewardId);

            if (! $reward || ! in_array($reward->status, [CustomerReward::STATUS_DELIVERING, CustomerReward::STATUS_UNKNOWN], true)) {
                return;
            }

            if ($result->status === VendorResult::DELIVERED) {
                $reward->forceFill(['status' => CustomerReward::STATUS_DELIVERED, 'delivered_at' => now(), 'failure_reason' => null])->save();
                $this->event($reward->id, 'delivered', $result->details);

                return;
            }

            if ($result->status === VendorResult::FAILED) {
                $reward->forceFill(['status' => CustomerReward::STATUS_FAILED, 'failure_reason' => Str::limit((string) $result->message, 250, '')])->save();
                $this->event($reward->id, 'delivery_failed', ['reason' => $result->message, 'code' => $result->code]);

                return;
            }

            if ($reward->status === CustomerReward::STATUS_UNKNOWN) {
                return;
            }

            $reward->forceFill(['status' => CustomerReward::STATUS_UNKNOWN, 'failure_reason' => Str::limit((string) $result->message, 250, '')])->save();
            $this->event($reward->id, 'delivery_unknown', ['reason' => $result->message, 'code' => $result->code]);
        });
    }

    private function event(int $rewardId, string $type, array $details): void
    {
        CustomerRewardEvent::query()->create([
            'customer_reward_id' => $rewardId,
            'actor_id' => null,
            'event_type' => $type,
            'details' => $details,
        ]);
    }
}
