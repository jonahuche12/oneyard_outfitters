<?php

namespace App\Support\Stores;

use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Read-only sales chart payloads for one store over N Lagos days. */
class SalesChartData
{
    public const RANGES = [7, 28, 90];

    public static function forStore(Store $store, ?int $days = null): array
    {
        $days = in_array($days, self::RANGES, true) ? $days : 28;
        $tz = StoreBusinessDay::timezone();
        $today = Carbon::now($tz)->startOfDay();
        $from = $today->copy()->subDays($days - 1);
        $fromUtc = $from->copy()->utc();
        $toUtc = $today->copy()->endOfDay()->utc();

        $local = fn ($v) => Carbon::parse($v, 'UTC')->setTimezone($tz);

        $sales = DB::table('stock_sales')
            ->where('store_id', $store->id)
            ->whereBetween('sold_at', [$fromUtc, $toUtc])
            ->get(['total_amount', 'sold_at']);

        $payments = DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $store->id)
            ->whereBetween('p.paid_at', [$fromUtc, $toUtc])
            ->get(['p.amount', 'p.payment_method', 'p.paid_at']);

        $revenue = $sales->groupBy(fn ($r) => $local($r->sold_at)->format('Y-m-d'))
            ->map(fn ($g) => (float) $g->sum('total_amount'));
        $collected = $payments->groupBy(fn ($r) => $local($r->paid_at)->format('Y-m-d'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $labels = $revenueSeries = $collectedSeries = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $k = $d->format('Y-m-d');
            $labels[] = $d->format('d M');
            $revenueSeries[] = $revenue[$k] ?? 0.0;
            $collectedSeries[] = $collected[$k] ?? 0.0;
        }

        $methods = $payments->groupBy('payment_method')
            ->map(fn ($g) => (float) $g->sum('amount'))->sortDesc();

        $items = DB::table('stock_sale_items as i')
            ->join('stock_sales as s', 's.id', '=', 'i.stock_sale_id')
            ->join('stock_items as it', 'it.id', '=', 'i.stock_item_id')
            ->where('s.store_id', $store->id)
            ->whereBetween('s.sold_at', [$fromUtc, $toUtc])
            ->groupBy('it.id', 'it.name')
            ->selectRaw('it.name, SUM(i.line_total) AS revenue')
            ->orderByDesc('revenue')->limit(10)->get();

        $weekday = array_fill(0, 7, 0.0);
        foreach ($sales as $r) {
            $weekday[($local($r->sold_at)->dayOfWeekIso) - 1] += (float) $r->total_amount;
        }

        $open = DB::table('stock_sales as s')
            ->where('s.store_id', $store->id)
            ->whereRaw('s.total_amount > COALESCE((SELECT SUM(p.amount) FROM stock_sale_payments p WHERE p.stock_sale_id = s.id), 0)')
            ->selectRaw('s.sold_at, s.total_amount - COALESCE((SELECT SUM(p.amount) FROM stock_sale_payments p WHERE p.stock_sale_id = s.id), 0) - COALESCE((SELECT SUM(r.balance_applied) FROM stock_sale_returns r WHERE r.stock_sale_id = s.id), 0) AS balance')
            ->get();
        $buckets = ['0-7 days' => 0.0, '8-30 days' => 0.0, '31-60 days' => 0.0, 'Over 60 days' => 0.0];
        foreach ($open as $r) {
            $age = $local($r->sold_at)->startOfDay()->diffInDays($today);
            $key = $age <= 7 ? '0-7 days' : ($age <= 30 ? '8-30 days' : ($age <= 60 ? '31-60 days' : 'Over 60 days'));
            $buckets[$key] += (float) $r->balance;
        }

        $bar = fn (array $l, array $sets, bool $h = false) => [
            'type' => 'bar', 'horizontal' => $h, 'format' => 'currency', 'labels' => $l, 'datasets' => $sets,
        ];

        return [
            'days' => $days,
            'ranges' => self::RANGES,
            'daily' => (array_sum($revenueSeries) + array_sum($collectedSeries)) > 0
                ? $bar($labels, [
                    ['label' => 'Sales revenue', 'data' => $revenueSeries, 'color' => '#334155'],
                    ['label' => 'Collected', 'data' => $collectedSeries, 'color' => '#4f46e5'],
                ]) : null,
            'methods' => $methods->sum() > 0 ? [
                'type' => 'doughnut', 'format' => 'currency',
                'labels' => $methods->keys()->map(fn ($m) => Str::headline($m))->all(),
                'datasets' => [['label' => 'Collected', 'data' => $methods->values()->all()]],
            ] : null,
            'items' => $items->isEmpty() ? null : $bar(
                $items->pluck('name')->map(fn ($n) => Str::limit($n, 28))->all(),
                [['label' => 'Revenue', 'data' => $items->pluck('revenue')->map(fn ($v) => (float) $v)->all(), 'color' => '#4f46e5']],
                true
            ),
            'weekday' => array_sum($weekday) > 0 ? $bar(
                ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                [['label' => 'Revenue', 'data' => $weekday, 'color' => '#059669']]
            ) : null,
            'aging' => array_sum($buckets) > 0 ? $bar(
                array_keys($buckets),
                [['label' => 'Outstanding', 'data' => array_values($buckets), 'color' => '#f59e0b']]
            ) : null,
        ];
    }
}
