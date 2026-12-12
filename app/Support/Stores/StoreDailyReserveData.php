<?php

namespace App\Support\Stores;

use App\Models\Store;
use App\Models\StoreDailyReserve;

/** Read-only: today's accruing reserve and the latest saved reserves for one store. */
class StoreDailyReserveData
{
    public static function forStore(Store $store): array
    {
        $record = $store->dailyCashRecords()
            ->whereDate('business_date', StoreBusinessDay::today())
            ->first();

        $live = null;

        if ($record) {
            $live = StoreDailyReserveCalculator::forRecord($record);
            $live['closed'] = $record->closed_by !== null;
        }

        $pending = StoreDailyReserve::query()
            ->where('store_id', $store->id)
            ->where('status', StoreDailyReserve::STATUS_PENDING)
            ->pluck('amount')
            ->reduce(fn ($carry, $amount) => bcadd($carry, (string) $amount, 2), '0.00');

        $confirmed = StoreDailyReserve::query()
            ->where('store_id', $store->id)
            ->where('status', StoreDailyReserve::STATUS_CONFIRMED)
            ->pluck('amount')
            ->reduce(fn ($carry, $amount) => bcadd($carry, (string) $amount, 2), '0.00');

        return [
            'live' => $live,
            'pending_total' => $pending,
            'confirmed_total' => $confirmed,
            'recent' => StoreDailyReserve::query()
                ->where('store_id', $store->id)
                ->orderByDesc('business_date')
                ->limit(7)
                ->get(),
        ];
    }
}
