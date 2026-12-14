<?php

namespace App\Support\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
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
        if (! config('rewards.enabled')) {
            return;
        }

        DB::afterCommit(function () use ($saleId): void {
            try {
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
