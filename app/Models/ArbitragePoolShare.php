<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One partner's frozen share of a finalized pool. Append-only. */
class ArbitragePoolShare extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'arbitrage_pool_id',
        'user_id',
        'principal',
        'amount',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Pool shares cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Pool shares cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'principal' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(ArbitragePool::class, 'arbitrage_pool_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
