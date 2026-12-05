<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StoreDebtAddition extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Debt additions are append-only.'));
        static::deleting(fn () => throw new LogicException('Debt additions cannot be deleted.'));
    }

    public function debt(): BelongsTo { return $this->belongsTo(StoreDebt::class, 'store_debt_id'); }
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
