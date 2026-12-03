<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Frozen per-store profit that fed one cycle. Append-only. */
class ArbitrageCycleStoreProfit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'arbitrage_cycle_id',
        'store_id',
        'revenue',
        'collections',
        'collected_margin',
        'operating_expenses',
        'net_profit',
        'closed_days',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Cycle store profits cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Cycle store profits cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'revenue' => 'decimal:2',
            'collections' => 'decimal:2',
            'collected_margin' => 'decimal:2',
            'operating_expenses' => 'decimal:2',
            'net_profit' => 'decimal:2',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(ArbitrageCycle::class, 'arbitrage_cycle_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
