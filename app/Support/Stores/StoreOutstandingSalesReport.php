<?php

namespace App\Support\Stores;

use App\Models\StockSale;
use App\Models\Store;
use Carbon\Carbon;

/** Read-only data for the outstanding sales report (screen filters, PDF). */
class StoreOutstandingSalesReport
{
    public const OUTSTANDING_SQL = 'stock_sales.total_amount > (
        select coalesce(sum(stock_sale_payments.amount), 0)
        from stock_sale_payments
        where stock_sale_payments.stock_sale_id = stock_sales.id
    ) + (
        select coalesce(sum(stock_sale_returns.balance_applied), 0)
        from stock_sale_returns
        where stock_sale_returns.stock_sale_id = stock_sales.id
    )';

    /** @return array{rows: array<int, array<string, mixed>>, totals: array<string, string>, count: int} */
    public static function forStore(Store $store, array $filters = []): array
    {
        $query = StockSale::query()->where('store_id', $store->id)->whereRaw(self::OUTSTANDING_SQL);

        if (filled($filters['sales_date'] ?? null)) {
            $query->whereDate('sold_at', $filters['sales_date']);
        } elseif (filled($filters['sales_from'] ?? null) && filled($filters['sales_to'] ?? null)) {
            $query->whereBetween('sold_at', [
                Carbon::createFromFormat('Y-m-d', $filters['sales_from'])->startOfDay(),
                Carbon::createFromFormat('Y-m-d', $filters['sales_to'])->endOfDay(),
            ]);
        }

        $sales = $query->with('customer')->withSum('payments', 'amount')->orderBy('sold_at')->orderBy('id')->get();
        $applied = StoreSaleBalance::appliedBySale($store->id);
        $tz = config('stores.timezone', 'Africa/Lagos');
        $today = Carbon::now($tz)->startOfDay();

        $rows = [];
        $totals = ['total' => '0.00', 'paid' => '0.00', 'returns' => '0.00', 'balance' => '0.00'];

        foreach ($sales as $sale) {
            $total = number_format((float) $sale->total_amount, 2, '.', '');
            $paid = number_format((float) ($sale->payments_sum_amount ?? 0), 2, '.', '');
            $ret = number_format((float) ($applied[$sale->id] ?? 0), 2, '.', '');
            $bal = bcsub(bcsub($total, $paid, 2), $ret, 2);
            if (bccomp($bal, '0', 2) < 0) {
                $bal = '0.00';
            }
            $soldDay = $sale->sold_at ? $sale->sold_at->copy()->timezone($tz)->startOfDay() : $today;

            $rows[] = [
                'customer' => $sale->customer_name ?: ($sale->customer?->name ?? 'Walk-in customer'),
                'phone' => $sale->customer_phone ?: ($sale->customer?->phone ?? ''),
                'sale_number' => $sale->sale_number,
                'date' => $sale->sold_at?->copy()->timezone($tz)->format('d M Y'),
                'total' => $total, 'paid' => $paid, 'returns' => $ret, 'balance' => $bal,
                'age_days' => max(0, (int) $soldDay->diffInDays($today)),
            ];

            $totals['total'] = bcadd($totals['total'], $total, 2);
            $totals['paid'] = bcadd($totals['paid'], $paid, 2);
            $totals['returns'] = bcadd($totals['returns'], $ret, 2);
            $totals['balance'] = bcadd($totals['balance'], $bal, 2);
        }

        return ['rows' => $rows, 'totals' => $totals, 'count' => count($rows)];
    }
}
