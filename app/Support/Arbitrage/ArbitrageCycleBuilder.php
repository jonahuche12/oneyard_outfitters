<?php

namespace App\Support\Arbitrage;

use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: finds the next arbitrage cycle.
 *
 * A business day is a Lagos date on which at least one store has a daily cash
 * record that was closed with both closing balances. A cycle is the next N
 * distinct business dates (oldest first) on or after the cut-over date that are
 * not already in a saved cycle. Dates need not be consecutive. A store record
 * that is still open on or before the cycle's last date holds the cycle.
 * Writes nothing.
 */
class ArbitrageCycleBuilder
{
    public function next(): array
    {
        $size = max(1, (int) config('arbitrage.cycle_days', 6));
        $cutover = config('arbitrage.cutover_date');
        $cutover = $cutover ? substr((string) $cutover, 0, 10) : null;
        $today = StoreBusinessDay::today();

        $assigned = DB::table('arbitrage_cycle_days')
            ->pluck('business_date')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->all();

        $closedDates = DB::table('store_daily_cash_records')
            ->whereNotNull('closed_by')
            ->whereNotNull('closing_cash')
            ->whereNotNull('closing_bank')
            ->when($cutover, fn ($q) => $q->whereDate('business_date', '>=', $cutover))
            ->distinct()
            ->orderBy('business_date')
            ->pluck('business_date')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->reject(fn ($d) => in_array($d, $assigned, true))
            ->values();

        $days = $closedDates->take($size)->all();
        $ready = count($days) === $size;
        $lastDate = $ready ? $days[$size - 1] : null;

        $unclosed = DB::table('store_daily_cash_records')
            ->whereNull('closed_by')
            ->when($cutover, fn ($q) => $q->whereDate('business_date', '>=', $cutover))
            ->orderBy('business_date')
            ->orderBy('store_id')
            ->get(['store_id', 'business_date'])
            ->map(fn ($r) => [
                'store_id' => (int) $r->store_id,
                'business_date' => substr((string) $r->business_date, 0, 10),
            ])
            ->reject(fn ($r) => in_array($r['business_date'], $assigned, true))
            ->filter(fn ($r) => $ready ? $r['business_date'] <= $lastDate : $r['business_date'] < $today)
            ->values()
            ->all();

        return [
            'cycle_number' => (int) DB::table('arbitrage_cycles')->max('cycle_number') + 1,
            'size' => $size,
            'ready' => $ready,
            'days' => $days,
            'from' => $days[0] ?? null,
            'to' => $lastDate,
            'unclosed_in_span' => $unclosed,
        ];
    }
}
