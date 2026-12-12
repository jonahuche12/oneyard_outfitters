<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * The amount a store sets aside from one business day's sales, waiting for
 * finance to transfer and confirm it. A pending row can be refreshed or removed
 * (a reopened day); a confirmed row never changes.
 */
#[Fillable([
    'store_id',
    'store_daily_cash_record_id',
    'business_date',
    'sales_count',
    'sales_total',
    'rate',
    'amount',
    'status',
    'confirmed_by',
    'confirmed_at',
    'account',
    'reference',
    'note',
])]
class StoreDailyReserve extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';

    protected static function booted(): void
    {
        static::updating(function (self $row): void {
            if ($row->getOriginal('status') !== self::STATUS_PENDING) {
                throw new LogicException('A confirmed reserve cannot be changed.');
            }
        });

        static::deleting(function (self $row): void {
            if ($row->status !== self::STATUS_PENDING) {
                throw new LogicException('A confirmed reserve cannot be deleted.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'sales_total' => 'decimal:2',
            'rate' => 'decimal:4',
            'amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function dailyCashRecord(): BelongsTo
    {
        return $this->belongsTo(StoreDailyCashRecord::class, 'store_daily_cash_record_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
