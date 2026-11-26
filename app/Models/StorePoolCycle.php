<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class StorePoolCycle extends Model
{
    public const STATUS_ACCUMULATING = 'accumulating';
    public const STATUS_READY = 'ready';
    public const STATUS_HELD = 'held';
    public const STATUS_FINALIZED = 'finalized';

    public const STATUSES = [
        self::STATUS_ACCUMULATING,
        self::STATUS_READY,
        self::STATUS_HELD,
        self::STATUS_FINALIZED,
    ];

    protected $fillable = ['store_id', 'cycle_number', 'start_date', 'end_date', 'status'];

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException('Store pool cycles cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(StorePoolCycleDay::class);
    }

    public function pool(): HasOne
    {
        return $this->hasOne(StorePool::class);
    }
}
