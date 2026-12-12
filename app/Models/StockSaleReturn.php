<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'store_id', 'stock_item_id', 'stock_sale_id', 'stock_sale_item_id',
    'quantity', 'unit_price', 'return_value', 'unit_cost',
    'customer_name', 'customer_phone',
    'balance_applied', 'refundable_amount', 'refunded_amount', 'refund_method', 'store_debt_id',
    'condition', 'reason', 'store_daily_cash_record_id', 'created_by',
])]
class StockSaleReturn extends Model
{
    public const UPDATED_AT = null;

    public const CONDITION_RESTOCK = 'restock';
    public const CONDITION_DAMAGED = 'damaged';

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'return_value' => 'decimal:2',
            'unit_cost' => 'decimal:6',
            'balance_applied' => 'decimal:2',
            'refundable_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Recorded returns are immutable.'));
        static::deleting(fn () => throw new LogicException('Recorded returns cannot be deleted.'));
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function stockItem(): BelongsTo { return $this->belongsTo(StockItem::class); }
    public function sale(): BelongsTo { return $this->belongsTo(StockSale::class, 'stock_sale_id'); }
    public function saleItem(): BelongsTo { return $this->belongsTo(StockSaleItem::class, 'stock_sale_item_id'); }
    public function debt(): BelongsTo { return $this->belongsTo(StoreDebt::class, 'store_debt_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    /** Money still owed to the customer for this return. */
    public function owedAmount(): string
    {
        return bcsub((string) $this->refundable_amount, (string) $this->refunded_amount, 2);
    }
}
