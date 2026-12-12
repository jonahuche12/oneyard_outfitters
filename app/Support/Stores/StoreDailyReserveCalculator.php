<?php

namespace App\Support\Stores;

use App\Models\StockSale;
use App\Models\StoreDailyCashRecord;
use Carbon\CarbonImmutable;

/**
 * Read-only: what a store sets aside from one business day's sales.
 *
 * Every sale adds `rate` of its total (1% by default), rounded half up to the
 * cent; the day's amount is the sum. A sale belongs to the Lagos day of its
 * sold_at. Tips are not part of a sale total. Writes nothing.
 */
class StoreDailyReserveCalculator
{
    public static function rate(): string
    {
        return number_format((float) config('stores.daily_reserve_rate', 0.01), 4, '.', '');
    }

    /** Days before the start date (when one is set) never create a reserve. */
    public static function applies(string $businessDate): bool
    {
        $start = config('stores.daily_reserve_start_date');

        return ! $start || substr($businessDate, 0, 10) >= substr((string) $start, 0, 10);
    }

    /** @return array{applies: bool, business_date: string, sales_count: int, sales_total: string, rate: string, amount: string} */
    public static function forRecord(StoreDailyCashRecord $record): array
    {
        $date = $record->business_date->toDateString();
        $rate = self::rate();

        $empty = [
            'applies' => self::applies($date),
            'business_date' => $date,
            'sales_count' => 0,
            'sales_total' => '0.00',
            'rate' => $rate,
            'amount' => '0.00',
        ];

        if (! $empty['applies']) {
            return $empty;
        }

        $start = CarbonImmutable::parse($date, StoreBusinessDay::timezone())->startOfDay()->utc();

        $totals = StockSale::query()
            ->where('store_id', $record->store_id)
            ->where('sold_at', '>=', $start->format('Y-m-d H:i:s'))
            ->where('sold_at', '<', $start->addDay()->format('Y-m-d H:i:s'))
            ->pluck('total_amount');

        $salesTotal = '0.00';
        $amount = '0.00';

        foreach ($totals as $total) {
            $total = bcadd((string) $total, '0', 2);
            $salesTotal = bcadd($salesTotal, $total, 2);
            $amount = bcadd($amount, self::roundHalfUp(bcmul($total, $rate, 6)), 2);
        }

        return array_merge($empty, [
            'sales_count' => $totals->count(),
            'sales_total' => $salesTotal,
            'amount' => $amount,
        ]);
    }

    private static function roundHalfUp(string $value): string
    {
        return bcadd($value, '0.005', 2);
    }
}
