<?php

namespace App\Support\Stores;

use App\Models\StockSale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Read-only statement for one sale: items, payments, returns and the balance. No cost or profit. */
class StoreSaleStatement
{
    public static function forSale(StockSale $sale): array
    {
        $tz = config('stores.timezone', 'Africa/Lagos');
        $m = fn ($v) => number_format((float) $v, 2, '.', '');
        $when = fn ($v) => $v ? Carbon::parse($v, 'UTC')->setTimezone($tz)->format('d M Y, h:i A') : '';

        $items = DB::table('stock_sale_items as i')->join('stock_items as it', 'it.id', '=', 'i.stock_item_id')
            ->where('i.stock_sale_id', $sale->id)->orderBy('i.id')
            ->get(['i.quantity', 'i.unit_selling_price', 'i.line_total', 'it.name', 'it.description', 'it.unit'])
            ->map(fn ($r) => [
                'name' => $r->name ?: $r->description, 'unit' => $r->unit ?: '',
                'quantity' => rtrim(rtrim(number_format((float) $r->quantity, 3, '.', ''), '0'), '.') ?: '0',
                'unit_price' => $m($r->unit_selling_price), 'line_total' => $m($r->line_total),
            ])->all();

        $paid = '0.00';
        $payments = [];
        foreach (DB::table('stock_sale_payments')->where('stock_sale_id', $sale->id)->orderBy('paid_at')->orderBy('id')->get() as $p) {
            $paid = bcadd($paid, $m($p->amount), 2);
            $payments[] = ['date' => $when($p->paid_at), 'method' => ucfirst((string) $p->payment_method), 'reference' => $p->reference, 'amount' => $m($p->amount)];
        }

        $applied = '0.00';
        $returns = [];
        foreach (DB::table('stock_sale_returns as r')->join('stock_items as it', 'it.id', '=', 'r.stock_item_id')
            ->where('r.stock_sale_id', $sale->id)->orderBy('r.created_at')->orderBy('r.id')
            ->get(['r.created_at', 'r.quantity', 'r.return_value', 'r.balance_applied', 'r.refunded_amount', 'it.name', 'it.description']) as $r) {
            $applied = bcadd($applied, $m($r->balance_applied), 2);
            $returns[] = [
                'date' => $when($r->created_at), 'name' => $r->name ?: $r->description,
                'quantity' => rtrim(rtrim(number_format((float) $r->quantity, 3, '.', ''), '0'), '.') ?: '0',
                'value' => $m($r->return_value), 'applied' => $m($r->balance_applied), 'refunded' => $m($r->refunded_amount),
            ];
        }

        $total = $m($sale->total_amount);
        $balance = bcsub(bcsub($total, $paid, 2), $applied, 2);
        if (bccomp($balance, '0', 2) < 0) {
            $balance = '0.00';
        }

        return [
            'sale_number' => $sale->sale_number,
            'date' => $when($sale->sold_at),
            'customer' => $sale->customer_name ?: 'Walk-in customer',
            'phone' => $sale->customer_phone ?: '',
            'items' => $items, 'payments' => $payments, 'returns' => $returns,
            'totals' => ['total' => $total, 'paid' => $paid, 'returns_applied' => $applied, 'balance' => $balance],
        ];
    }
}
