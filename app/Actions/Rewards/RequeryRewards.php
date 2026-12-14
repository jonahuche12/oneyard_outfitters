<?php

namespace App\Actions\Rewards;

use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Jobs\DeliverSaleRewardJob;
use Illuminate\Support\Facades\DB;
use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\VendorResult;
use Throwable;

class RequeryRewards
{
    public function __construct(private readonly DeliverReward $deliver)
    {
    }

    /** Settles unknown and long-stuck delivering rewards. Returns how many were checked. */
    public function execute(): int
    {
        $vendor = AirtimeVendors::make();

        $rewards = CustomerReward::query()
            ->whereNotNull('vendor_reference')
            ->where(function ($q): void {
                $q->where('status', CustomerReward::STATUS_UNKNOWN)
                    ->orWhere(function ($q2): void {
                        $q2->where('status', CustomerReward::STATUS_DELIVERING)
                            ->where('updated_at', '<', now()->subMinutes(10));
                    });
            })
            ->get(['id', 'vendor_reference']);

        foreach ($rewards as $reward) {
            try {
                $result = $vendor->query((string) $reward->vendor_reference);
            } catch (Throwable $e) {
                $result = VendorResult::unknown('Vendor query did not complete.');
            }

            $this->deliver->settle($reward->id, $result);
        }

        return $rewards->count();
    }

    /** Dispatches delivery again for rewards stuck in claimed. Safe: delivery locks and needs claimed. */
    public function redispatchStuckClaims(int $limit = 20): int
    {
        $ids = CustomerReward::query()
            ->where('status', CustomerReward::STATUS_CLAIMED)
            ->where('claimed_at', '<', now()->subMinutes(10))
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($ids as $id) {
            DeliverSaleRewardJob::dispatch((int) $id);
        }

        return $ids->count();
    }

    /** Flags rewards unknown for over 24 hours for an admin. Never fails or re-buys them. */
    public function flagOldUnknowns(): int
    {
        $ids = CustomerReward::query()
            ->where('status', CustomerReward::STATUS_UNKNOWN)
            ->whereNull('needs_review_at')
            ->where('updated_at', '<', now()->subHours(24))
            ->pluck('id');

        $flagged = 0;

        foreach ($ids as $id) {
            $flagged += DB::transaction(function () use ($id): int {
                $reward = CustomerReward::query()->lockForUpdate()->find($id);

                if (! $reward || $reward->status !== CustomerReward::STATUS_UNKNOWN || $reward->needs_review_at !== null) {
                    return 0;
                }

                $reward->forceFill([
                    'needs_review_at' => now(),
                    'review_reason' => 'Delivery result still unknown after 24 hours; check with the vendor.',
                ])->save();

                CustomerRewardEvent::query()->create([
                    'customer_reward_id' => $reward->id,
                    'actor_id' => null,
                    'event_type' => 'flagged_for_review',
                    'details' => ['reason' => 'unknown_over_24h'],
                ]);

                return 1;
            });
        }

        return $flagged;
    }
}
