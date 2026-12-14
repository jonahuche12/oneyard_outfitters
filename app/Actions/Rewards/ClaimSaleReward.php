<?php

namespace App\Actions\Rewards;

use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Jobs\DeliverSaleRewardJob;
use Illuminate\Support\Facades\DB;

class ClaimSaleReward
{
    /** Returns the claimed reward, or null when the link is not usable. */
    public function execute(string $token, string $network, string $product): ?CustomerReward
    {
        return DB::transaction(function () use ($token, $network, $product): ?CustomerReward {
            $reward = CustomerReward::query()
                ->where('claim_token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (! $reward || ! self::usable($reward)) {
                return null;
            }

            $reward->forceFill([
                'status' => CustomerReward::STATUS_CLAIMED,
                'claimed_at' => now(),
                'network' => $network,
                'product_type' => $product,
                'claim_token_hash' => null,
            ])->save();

            CustomerRewardEvent::query()->create([
                'customer_reward_id' => $reward->id,
                'actor_id' => null,
                'event_type' => 'claimed',
                'details' => ['network' => $network, 'product_type' => $product],
            ]);

            $rewardId = (int) $reward->id;
            DB::afterCommit(fn () => DeliverSaleRewardJob::dispatch($rewardId));

            return $reward;
        });
    }

    public static function usable(CustomerReward $reward): bool
    {
        return in_array($reward->status, [CustomerReward::STATUS_PENDING, CustomerReward::STATUS_SENT], true)
            && $reward->claim_expires_at !== null
            && $reward->claim_expires_at->isFuture();
    }
}
