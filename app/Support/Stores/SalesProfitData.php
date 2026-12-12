<?php

namespace App\Support\Stores;

use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Read-only gross profit for one store over N Lagos days.
 * Profit = line total minus the cost recorded when the item was sold.
 * Lines with no cost snapshot are counted and left out, never treated as free.
 *
 * Only call this for a user allowed by StorePolicy::viewProfit.
 */
class SalesProfitData
{
    public static function forStore(Store $store, ?int $days = null): array
    {
        $days = in_array($days, SalesChartData::RANGES, true) ? $days : 28;
        $tz = StoreBusinessDay::timezone();
        $today = Carbon::now($tz)->startOfDay();
        $from = $today->copy()->subDays($days - 1);
        $fromUtc = $from->copy()->utc();
        $toUtc = $today->copy()->endOfDay()->utc();

        $rows = DB::table('stock_sale_items as i')
            ->join('stock_sales as s', 's.id', '=', 'i.stock_sale_id')
            ->join('stock_items as it', 'it.id', '=', 'i.stock_item_id')
            ->where('s.store_id', $store->id)
            ->whereBetween('s.sold_at', [$fromUtc, $toUtc])
            ->get(['s.sold_at', 'i.line_total', 'i.line_cost_snapshot', 'it.id as item_id', 'it.name']);

        $m = fn ($v) => number_format((float) $v, 2, '.', '');

        $revenue = $costedRevenue = $cost = $uncostedRevenue = '0.00';
        $uncosted = 0;
        $byDay = [];
        $byItem = [];

        foreach ($rows as $r) {
            $line = $m($r->line_total);
            $revenue = bcadd($revenue, $line, 2);

            if ($r->line_cost_snapshot === null) {
                $uncosted++;
                $uncostedRevenue = bcadd($uncostedRevenue, $line, 2);
                continue;
            }

            $lineCost = $m($r->line_cost_snapshot);
            $lineProfit = bcsub($line, $lineCost, 2);

            $costedRevenue = bcadd($costedRevenue, $line, 2);
            $cost = bcadd($cost, $lineCost, 2);

            $day = Carbon::parse($r->sold_at, 'UTC')->setTimezone($tz)->format('Y-m-d');
            $byDay[$day] = bcadd($byDay[$day] ?? '0.00', $lineProfit, 2);

            $byItem[$r->item_id] ??= ['name' => $r->name, 'profit' => '0.00'];
            $byItem[$r->item_id]['profit'] = bcadd($byItem[$r->item_id]['profit'], $lineProfit, 2);
        }

        // Returns reduce revenue, cost and profit exactly as the store dashboard does.
        $returnRows = DB::table('stock_sale_returns as r')
            ->join('stock_items as it', 'it.id', '=', 'r.stock_item_id')
            ->where('r.store_id', $store->id)
            ->whereBetween('r.created_at', [$fromUtc, $toUtc])
            ->get(['r.created_at', 'r.return_value', 'r.quantity', 'r.unit_cost', 'it.id as item_id', 'it.name']);

        foreach ($returnRows as $ret) {
            $value = $m($ret->return_value);
            $retCost = bcround(bcmul(number_format((float) $ret->quantity, 3, '.', ''), (string) ($ret->unit_cost ?? '0'), 8), 2);
            $retProfit = bcsub($value, $retCost, 2);

            $revenue = bcsub($revenue, $value, 2);
            $costedRevenue = bcsub($costedRevenue, $value, 2);
            $cost = bcsub($cost, $retCost, 2);

            $day = Carbon::parse($ret->created_at, 'UTC')->setTimezone($tz)->format('Y-m-d');
            $byDay[$day] = bcsub($byDay[$day] ?? '0.00', $retProfit, 2);

            $byItem[$ret->item_id] ??= ['name' => $ret->name, 'profit' => '0.00'];
            $byItem[$ret->item_id]['profit'] = bcsub($byItem[$ret->item_id]['profit'], $retProfit, 2);
        }

        $profit = bcsub($costedRevenue, $cost, 2);
        // bcdiv truncates, so work to three decimals and round half up to one.
        $margin = bccomp($costedRevenue, '0', 2) > 0
            ? number_format((float) bcdiv(bcmul($profit, '100', 6), $costedRevenue, 3), 1, '.', '')
            : null;

        $labels = $series = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $labels[] = $d->format('d M');
            $series[] = (float) ($byDay[$d->format('Y-m-d')] ?? 0);
        }

        usort($byItem, fn ($a, $b) => bccomp($b['profit'], $a['profit'], 2));
        $byItem = array_slice($byItem, 0, 10);

        $bar = fn (array $l, array $sets, bool $h = false) => [
            'type' => 'bar', 'horizontal' => $h, 'format' => 'currency', 'labels' => $l, 'datasets' => $sets,
        ];

        return [
            'days' => $days,
            'ranges' => SalesChartData::RANGES,
            'totals' => [
                'revenue' => $revenue,
                'cost' => $cost,
                'profit' => $profit,
                'margin_percent' => $margin,
                'uncosted_lines' => $uncosted,
                'uncosted_revenue' => $uncostedRevenue,
            ],
            'daily' => $byDay === [] ? null : $bar($labels, [
                ['label' => 'Gross profit', 'data' => $series, 'color' => '#059669'],
            ]),
            'items' => $byItem === [] ? null : $bar(
                array_map(fn ($i) => Str::limit($i['name'], 28), $byItem),
                [['label' => 'Gross profit', 'data' => array_map(fn ($i) => (float) $i['profit'], $byItem), 'color' => '#059669']],
                true
            ),
        ];
    }
}
