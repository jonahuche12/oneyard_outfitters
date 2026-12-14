<?php

namespace App\Http\Controllers;

use App\Models\StockSale;
use App\Models\StockSaleReturn;
use Illuminate\Http\Response;

class PublicReceiptController extends Controller
{
    public function show(StockSale $sale): Response
    {
        $sale->load(['store', 'items.stockItem', 'payments']);

        $returns = StockSaleReturn::query()
            ->where('stock_sale_id', $sale->id)
            ->orderBy('id')
            ->get();

        $paid = '0.00';
        foreach ($sale->payments as $payment) {
            $paid = bcadd($paid, (string) $payment->amount, 2);
        }

        $returnValue = '0.00';
        $balanceApplied = '0.00';
        foreach ($returns as $return) {
            $returnValue = bcadd($returnValue, (string) $return->return_value, 2);
            $balanceApplied = bcadd($balanceApplied, (string) $return->balance_applied, 2);
        }

        $net = bcsub((string) $sale->total_amount, $returnValue, 2);
        $unpaid = bcsub(bcsub((string) $sale->total_amount, $paid, 2), $balanceApplied, 2);
        if (bccomp($unpaid, '0', 2) < 0) {
            $unpaid = '0.00';
        }

        return response()
            ->view('receipts.show', compact('sale', 'returns', 'paid', 'returnValue', 'net', 'unpaid'))
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }
}
