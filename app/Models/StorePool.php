<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class StorePool extends Model
{
    public const STATUS_READY = 'ready';
    public const STATUS_HELD = 'held';
    public const STATUS_FINALIZED = 'finalized';

    public const STATUSES = [
        self::STATUS_READY,
        self::STATUS_HELD,
        self::STATUS_FINALIZED,
    ];

    protected $fillable = [
        'store_pool_cycle_id',
        'store_id',
        'net_profit',
        'rate',
        'capped_amount',
        'performance_factor',
        'pool_amount',
        'reserve_amount',
        'staff_amount',
        'status',
        'hold_reasons',
        'snapshot',
        'finalized_by',
        'finalized_at',
    ];

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException('Store pools cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'net_profit' => 'decimal:2',
            'rate' => 'decimal:4',
            'capped_amount' => 'decimal:2',
            'performance_factor' => 'decimal:4',
            'pool_amount' => 'decimal:2',
            'reserve_amount' => 'decimal:2',
            'staff_amount' => 'decimal:2',
            'hold_reasons' => 'array',
            'snapshot' => 'array',
            'finalized_at' => 'datetime',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(StorePoolCycle::class, 'store_pool_cycle_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(StorePoolShare::class);
    }

    public function reserveEntries(): HasMany
    {
        return $this->hasMany(StoreReserveEntry::class);
    }
}
