<?php

namespace App\Support\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Models\CustomerReward;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SaleRewardHook
{
    /**
     * Evaluate a sale's reward once the surrounding transaction commits.
     * A failure here is logged and never breaks the sale, payment or return.
     */
    public static function afterCommit(int $saleId): void
    {
        DB::afterCommit(function () use ($saleId): void {
            try {
                // Off: create nothing, but keep applying returns to rewards that already exist.
                if (! RewardsFeature::enabled()
                    && ! CustomerReward::query()->where('stock_sale_id', $saleId)->exists()) {
                    return;
                }

                app(EvaluateSaleReward::class)->execute($saleId);
            } catch (Throwable $exception) {
                Log::error('Sale reward evaluation failed.', [
                    'sale_id' => $saleId,
                    'error' => $exception->getMessage(),
                ]);
            }
        });
    }
}
