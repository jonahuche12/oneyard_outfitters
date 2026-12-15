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
        // R5: re-evaluate the sale first so a returned sale cannot be claimed.
        $this->recheck($token);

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

    /**
     * Apply any returns made since the reward was created. Runs outside the claim
     * transaction so locks are taken sale first, then reward (same order as everywhere else).
     * A full return cancels the reward, so usable() fails afterwards; a partial return lowers it.
     */
    public function recheck(string $token): void
    {
        $probe = CustomerReward::query()
            ->where('claim_token_hash', hash('sha256', $token))
            ->first();

        if (! $probe || ! self::usable($probe)) {
            return;
        }

        app(EvaluateSaleReward::class)->execute((int) $probe->stock_sale_id);
    }

    public static function usable(CustomerReward $reward): bool
    {
        return in_array($reward->status, [CustomerReward::STATUS_PENDING, CustomerReward::STATUS_SENT], true)
            && $reward->claim_expires_at !== null
            && $reward->claim_expires_at->isFuture();
    }
}
