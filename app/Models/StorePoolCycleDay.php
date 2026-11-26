<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only: a closed day counts toward exactly one cycle, once. */
class StorePoolCycleDay extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['store_pool_cycle_id', 'store_daily_cash_record_id', 'business_date'];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Cycle days cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Cycle days cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return ['business_date' => 'date'];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(StorePoolCycle::class, 'store_pool_cycle_id');
    }

    public function dailyCashRecord(): BelongsTo
    {
        return $this->belongsTo(StoreDailyCashRecord::class, 'store_daily_cash_record_id');
    }
}
