<?php

namespace App\Support\Stores;

use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only: finds the next pool cycle for a store.
 *
 * A cycle is the next N closed daily-cash records (oldest first) on or after
 * the cut-over date that are not already part of a saved cycle. Days need not
 * be consecutive. Writes nothing.
 */
class StorePoolCycleBuilder
{
    public function __construct(private readonly Store $store)
    {
    }

    public function next(): array
    {
        $size = max(1, (int) config('stores.pool_cycle_days', 6));
        $cutover = config('stores.pool_cutover_date');
        $cutover = $cutover ? substr((string) $cutover, 0, 10) : null;
        $today = Carbon::now(StoreDashboardMetrics::timezone())->toDateString();
        $storeId = $this->store->id;

        $assigned = DB::table('store_pool_cycle_days as d')
            ->join('store_pool_cycles as c', 'c.id', '=', 'd.store_pool_cycle_id')
            ->where('c.store_id', $storeId)
            ->pluck('d.store_daily_cash_record_id')
            ->all();

        $base = fn () => DB::table('store_daily_cash_records')
            ->where('store_id', $storeId)
            ->when($cutover, fn ($q) => $q->whereDate('business_date', '>=', $cutover))
            ->when($assigned !== [], fn ($q) => $q->whereNotIn('id', $assigned));

        $closed = $base()
            ->whereNotNull('closed_by')
            ->whereNotNull('closing_cash')
            ->whereNotNull('closing_bank')
            ->orderBy('business_date')
            ->orderBy('id')
            ->limit($size)
            ->get(['id', 'business_date', 'closing_cash', 'closing_bank']);

        $days = $closed->map(fn ($r) => [
            'record_id' => (int) $r->id,
            'business_date' => substr((string) $r->business_date, 0, 10),
            'closing_total' => bcadd(
                StoreDashboardMetrics::money($r->closing_cash),
                StoreDashboardMetrics::money($r->closing_bank),
                2
            ),
        ])->all();

        $unclosed = $base()
            ->whereNull('closed_by')
            ->whereDate('business_date', '<', $today)
            ->orderBy('business_date')
            ->pluck('business_date')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->all();

        $ready = count($days) === $size;
        $lastDate = $ready ? $days[$size - 1]['business_date'] : null;

        return [
            'cycle_number' => (int) DB::table('store_pool_cycles')->where('store_id', $storeId)->max('cycle_number') + 1,
            'size' => $size,
            'ready' => $ready,
            'days' => $days,
            'from' => $days[0]['business_date'] ?? null,
            'to' => $lastDate,
            // Unclosed past days that fall inside the cycle's date span.
            'unclosed_in_span' => $ready
                ? array_values(array_filter($unclosed, fn ($d) => $d < $lastDate))
                : $unclosed,
        ];
    }
}
