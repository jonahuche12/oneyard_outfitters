<?php

namespace App\Support\Stores;

use Illuminate\Support\Facades\DB;

/**
 * A sale's unpaid balance is: total - payments - balance_applied by returns.
 * This holds the returns part so every consumer reads it the same way.
 */
class StoreSaleBalance
{
    public static function applied(int $saleId): string
    {
        return number_format((float) DB::table('stock_sale_returns')->where('stock_sale_id', $saleId)->sum('balance_applied'), 2, '.', '');
    }

    /** @return \Illuminate\Support\Collection<int|string, mixed> sale id => total applied */
    public static function appliedBySale(int $storeId)
    {
        return DB::table('stock_sale_returns')
            ->where('store_id', $storeId)
            ->whereNotNull('stock_sale_id')
            ->groupBy('stock_sale_id')
            ->selectRaw('stock_sale_id AS sale_id, SUM(balance_applied) AS applied')
            ->pluck('applied', 'sale_id');
    }
}
