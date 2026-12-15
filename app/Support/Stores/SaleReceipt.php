<?php

namespace App\Support\Stores;

use App\Models\StockSale;

/** Customer-safe receipt data: no phone, no payment references, no cost or profit. Net of returns. */
class SaleReceipt
{
    public static function forSale(StockSale $sale): array
    {
        $s = StoreSaleStatement::forSale($sale);

        $returned = '0.00';
        $returns = [];
        foreach ($s['returns'] as $row) {
            $returned = bcadd($returned, $row['value'], 2);
            $returns[] = [
                'date' => $row['date'],
                'name' => $row['name'],
                'quantity' => $row['quantity'],
                'value' => $row['value'],
            ];
        }

        $payments = array_map(fn (array $p): array => [
            'date' => $p['date'],
            'method' => $p['method'],
            'amount' => $p['amount'],
        ], $s['payments']);

        return [
            'sale_number' => $s['sale_number'],
            'date' => $s['date'],
            'customer' => $s['customer'],
            'items' => $s['items'],
            'payments' => $payments,
            'returns' => $returns,
            'totals' => [
                'total' => $s['totals']['total'],
                'returned' => $returned,
                'net' => bcsub($s['totals']['total'], $returned, 2),
                'paid' => $s['totals']['paid'],
                'balance' => $s['totals']['balance'],
            ],
        ];
    }
}
