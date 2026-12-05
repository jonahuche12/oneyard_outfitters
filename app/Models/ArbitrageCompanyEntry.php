<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only company reserve ledger for arbitrage pool remainders. */
class ArbitrageCompanyEntry extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_POOL_REMAINDER = 'pool_remainder';
    public const TYPE_CAP_EXCESS = 'cap_excess';

    protected $fillable = [
        'type',
        'amount',
        'arbitrage_pool_id',
        'reason',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Company entries cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Company entries cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public static function exactBalance(): string
    {
        $total = '0.00';

        foreach (static::query()->pluck('amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $total;
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(ArbitragePool::class, 'arbitrage_pool_id');
    }
}
