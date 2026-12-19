<?php

namespace App\Actions\Rewards;

use App\Jobs\DeliverSaleRewardJob;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\User;
use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class RetryRewardDelivery
{
    public const MAX_RETRIES = 3;

    public function execute(User $actor, int $rewardId, string $reason): CustomerReward
    {
        $actor = User::query()->find($actor->id);

        if (! $actor || ! $actor->is_active || ! $actor->hasPermission('rewards.manage')) {
            throw new AuthorizationException('You cannot retry reward deliveries.');
        }

        $reason = trim(Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ])->validate()['reason']);

        $preview = CustomerReward::query()->find($rewardId);

        if (! $preview || $preview->status !== CustomerReward::STATUS_FAILED) {
            throw ValidationException::withMessages(['reward' => 'Only failed rewards can be retried.']);
        }

        // Ask the vendor about the old purchase first, so it is never bought twice.
        $result = VendorResult::failed('No earlier purchase reference.');

        if (filled($preview->vendor_reference)) {
            try {
                $result = AirtimeVendors::for($preview->vendor)->query((string) $preview->vendor_reference);
            } catch (Throwable $e) {
                $result = VendorResult::unknown('Vendor query did not complete.');
            }
        }

        if ($result->status === VendorResult::UNKNOWN) {
            throw ValidationException::withMessages([
                'reward' => 'The vendor could not confirm the earlier purchase. Try again later.',
            ]);
        }

        return DB::transaction(function () use ($actor, $rewardId, $reason, $preview, $result): CustomerReward {
            $reward = CustomerReward::query()->lockForUpdate()->find($rewardId);

            if (
                ! $reward
                || $reward->status !== CustomerReward::STATUS_FAILED
                || $reward->vendor_reference !== $preview->vendor_reference
            ) {
                throw ValidationException::withMessages(['reward' => 'This reward changed. Reload and try again.']);
            }

            if ((int) $reward->recorded_by === (int) $actor->id) {
                throw new AuthorizationException('You cannot retry a reward for a sale you recorded.');
            }

            if ($result->status === VendorResult::DELIVERED) {
                $reward->forceFill([
                    'status' => CustomerReward::STATUS_DELIVERED,
                    'delivered_at' => now(),
                    'failure_reason' => null,
                ])->save();

                $this->event($reward->id, $actor->id, 'delivered', ['via' => 'retry_check', 'reason' => $reason]);

                return $reward;
            }

            $retries = CustomerRewardEvent::query()
                ->where('customer_reward_id', $reward->id)
                ->where('event_type', 'retry_requested')
                ->count();

            if ($retries >= self::MAX_RETRIES) {
                throw ValidationException::withMessages(['reward' => 'This reward has reached the retry limit.']);
            }

            $this->event($reward->id, $actor->id, 'retry_requested', [
                'reason' => $reason,
                'old_reference' => $reward->vendor_reference,
                'old_failure_reason' => $reward->failure_reason,
                'attempt' => $retries + 1,
            ]);

            $reward->forceFill([
                'status' => CustomerReward::STATUS_CLAIMED,
                'vendor_reference' => null,
                'failure_reason' => null,
            ])->save();

            $id = (int) $reward->id;
            DB::afterCommit(fn () => DeliverSaleRewardJob::dispatch($id));

            return $reward;
        });
    }

    private function event(int $rewardId, int $actorId, string $type, array $details): void
    {
        CustomerRewardEvent::query()->create([
            'customer_reward_id' => $rewardId,
            'actor_id' => $actorId,
            'event_type' => $type,
            'details' => $details,
        ]);
    }
}
