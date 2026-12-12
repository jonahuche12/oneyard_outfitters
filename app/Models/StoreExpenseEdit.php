<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'store_expense_id',
    'store_id',
    'edited_by',
    'reason',
    'old_amount',
    'new_amount',
    'old_category',
    'new_category',
    'old_payment_method',
    'new_payment_method',
    'old_description',
    'new_description',
])]
class StoreExpenseEdit extends Model
{
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Store expense edits are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Store expense edits are append-only.');
        });
    }

    protected function casts(): array
    {
        return [
            'old_amount' => 'decimal:2',
            'new_amount' => 'decimal:2',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(StoreExpense::class, 'store_expense_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}
