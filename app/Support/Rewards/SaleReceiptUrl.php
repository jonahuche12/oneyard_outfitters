<?php

namespace App\Support\Rewards;

use App\Models\StockSale;
use Illuminate\Support\Facades\URL;

class SaleReceiptUrl
{
    /** Signed link to the read-only receipt. The signature has no expiry. */
    public static function for(StockSale $sale): string
    {
        return URL::signedRoute('receipts.show', ['sale' => $sale->id]);
    }
}
