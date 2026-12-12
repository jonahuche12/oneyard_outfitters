<?php

namespace App\Actions\Stores;

use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyReserve;
use App\Support\Stores\StoreDailyReserveCalculator;

/**
 * Creates (or refreshes) the pending reserve for a business day that has just
 * been closed. Call it inside the closing transaction.
 *
 * - A confirmed reserve is never touched.
 * - A day before the start date, with no sales, or with a zero amount has no
 *   reserve; a stale pending row is removed.
 */
class CreateStoreDailyReserve
{
    public function execute(StoreDailyCashRecord $record): ?StoreDailyReserve
    {
        $calc = StoreDailyReserveCalculator::forRecord($record);

        $existing = StoreDailyReserve::query()
            ->where('store_daily_cash_record_id', $record->id)
            ->lockForUpdate()
            ->first();

        if ($existing && ! $existing->isPending()) {
            return $existing;
        }

        if (! $calc['applies'] || $calc['sales_count'] === 0 || bccomp($calc['amount'], '0', 2) === 0) {
            $existing?->delete();

            return null;
        }

        $values = [
            'business_date' => $calc['business_date'],
            'sales_count' => $calc['sales_count'],
            'sales_total' => $calc['sales_total'],
            'rate' => $calc['rate'],
            'amount' => $calc['amount'],
        ];

        if ($existing) {
            $existing->update($values);

            return $existing;
        }

        return StoreDailyReserve::query()->create($values + [
            'store_id' => $record->store_id,
            'store_daily_cash_record_id' => $record->id,
            'status' => StoreDailyReserve::STATUS_PENDING,
        ]);
    }
}
