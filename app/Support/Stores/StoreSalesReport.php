<?php

namespace App\Support\Stores;

use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only sales report for a Lagos-day period. Returns are netted the same way
 * the store dashboard does it: revenue minus return value, cost at the restock unit cost.
 * Profit keys exist only when $withProfit is true (caller checks StorePolicy::viewProfit).
 */
class StoreSalesReport
{
    public static function forStore(Store $store, array $filters = [], bool $withProfit = false): array
    {
        $tz = StoreBusinessDay::timezone();

        if (filled($filters['sales_date'] ?? null)) {
            $fromDay = $toDay = $filters['sales_date'];
        } elseif (filled($filters['sales_from'] ?? null) && filled($filters['sales_to'] ?? null)) {
            $fromDay = $filters['sales_from'];
            $toDay = $filters['sales_to'];
        } else {
            $fromDay = $toDay = (string) StoreBusinessDay::today();
        }

        $fromUtc = Carbon::createFromFormat('Y-m-d', $fromDay, $tz)->startOfDay()->utc();
        $toUtc = Carbon::createFromFormat('Y-m-d', $toDay, $tz)->endOfDay()->utc();
        $m = fn ($v) => number_format((float) $v, 2, '.', '');
        $q = fn ($v) => number_format((float) $v, 3, '.', '');

        $sales = DB::table('stock_sales')->where('store_id', $store->id)
            ->whereBetween('sold_at', [$fromUtc, $toUtc])->get(['total_amount']);
        $salesTotal = '0.00';
        foreach ($sales as $s) {
            $salesTotal = bcadd($salesTotal, $m($s->total_amount), 2);
        }

        $items = [];
        $costedRevenue = $cost = '0.00';
        $uncosted = 0;
        $lines = DB::table('stock_sale_items as i')
            ->join('stock_sales as s', 's.id', '=', 'i.stock_sale_id')
            ->join('stock_items as it', 'it.id', '=', 'i.stock_item_id')
            ->where('s.store_id', $store->id)->whereBetween('s.sold_at', [$fromUtc, $toUtc])
            ->get(['i.quantity', 'i.line_total', 'i.line_cost_snapshot', 'it.id as item_id', 'it.name', 'it.unit']);

        foreach ($lines as $l) {
            $row = $items[$l->item_id] ?? ['name' => $l->name, 'unit' => $l->unit ?: 'unspecified', 'quantity' => '0.000', 'revenue' => '0.00'];
            $row['quantity'] = bcadd($row['quantity'], $q($l->quantity), 3);
            $row['revenue'] = bcadd($row['revenue'], $m($l->line_total), 2);
            $items[$l->item_id] = $row;

            if ($l->line_cost_snapshot === null) {
                $uncosted++;
            } else {
                $costedRevenue = bcadd($costedRevenue, $m($l->line_total), 2);
                $cost = bcadd($cost, $m($l->line_cost_snapshot), 2);
            }
        }

        $ret = ['value' => '0.00', 'cost' => '0.00', 'refunded_cash' => '0.00', 'refunded_bank' => '0.00', 'applied' => '0.00', 'owed' => '0.00', 'count' => 0];
        $returns = DB::table('stock_sale_returns as r')
            ->join('stock_items as it', 'it.id', '=', 'r.stock_item_id')
            ->where('r.store_id', $store->id)->whereBetween('r.created_at', [$fromUtc, $toUtc])
            ->get(['r.return_value', 'r.quantity', 'r.unit_cost', 'r.balance_applied', 'r.refundable_amount', 'r.refunded_amount', 'r.refund_method', 'it.id as item_id', 'it.name', 'it.unit']);

        foreach ($returns as $r) {
            $value = $m($r->return_value);
            $rc = bcround(bcmul($q($r->quantity), (string) ($r->unit_cost ?? '0'), 8), 2);
            $ret['count']++;
            $ret['value'] = bcadd($ret['value'], $value, 2);
            $ret['cost'] = bcadd($ret['cost'], $rc, 2);
            $ret['applied'] = bcadd($ret['applied'], $m($r->balance_applied), 2);
            $ret['owed'] = bcadd($ret['owed'], bcsub($m($r->refundable_amount), $m($r->refunded_amount), 2), 2);
            if ($r->refund_method === 'bank') {
                $ret['refunded_bank'] = bcadd($ret['refunded_bank'], $m($r->refunded_amount), 2);
            } elseif ($r->refund_method === 'cash') {
                $ret['refunded_cash'] = bcadd($ret['refunded_cash'], $m($r->refunded_amount), 2);
            }

            $row = $items[$r->item_id] ?? ['name' => $r->name, 'unit' => $r->unit ?: 'unspecified', 'quantity' => '0.000', 'revenue' => '0.00'];
            $row['quantity'] = bcsub($row['quantity'], $q($r->quantity), 3);
            $row['revenue'] = bcsub($row['revenue'], $value, 2);
            $items[$r->item_id] = $row;

            $costedRevenue = bcsub($costedRevenue, $value, 2);
            $cost = bcsub($cost, $rc, 2);
        }

        usort($items, fn ($a, $b) => bccomp($b['revenue'], $a['revenue'], 2));

        $methods = [];
        $collected = $tips = '0.00';
        $pays = DB::table('stock_sale_payments as p')
            ->join('stock_sales as s', 's.id', '=', 'p.stock_sale_id')
            ->where('s.store_id', $store->id)->whereBetween('p.paid_at', [$fromUtc, $toUtc])
            ->get(['p.amount', 'p.tip_amount', 'p.payment_method']);
        foreach ($pays as $p) {
            $k = ucfirst((string) ($p->payment_method ?: 'other'));
            $methods[$k] = bcadd($methods[$k] ?? '0.00', $m($p->amount), 2);
            $collected = bcadd($collected, $m($p->amount), 2);
            $tips = bcadd($tips, $m($p->tip_amount), 2);
        }
        arsort($methods);

        $report = [
            'period' => ['from' => $fromDay, 'to' => $toDay],
            'sales_count' => $sales->count(),
            'sales_total' => $salesTotal,
            'returns' => $ret,
            'net_revenue' => bcsub($salesTotal, $ret['value'], 2),
            'collected' => $collected,
            'tips' => $tips,
            'methods' => $methods,
            'items' => array_values($items),
        ];

        if ($withProfit) {
            $profit = bcsub($costedRevenue, $cost, 2);
            $report['profit'] = [
                'cost' => $cost,
                'gross_profit' => $profit,
                'margin_percent' => bccomp($costedRevenue, '0', 2) > 0
                    ? number_format((float) bcdiv(bcmul($profit, '100', 6), $costedRevenue, 3), 1, '.', '') : null,
                'uncosted_lines' => $uncosted,
            ];
        }

        return $report;
    }
}
