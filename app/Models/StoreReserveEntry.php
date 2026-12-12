<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only store reserve ledger. Balance = sum of signed amounts. */
class StoreReserveEntry extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_CREDIT = 'credit';
    public const TYPE_SPEND = 'spend';
    public const TYPE_REVERSAL = 'reversal';
    public const TYPE_POOL_RESERVE = 'pool_reserve';
    public const TYPE_POOL_EXCESS = 'pool_excess';

    protected $fillable = [
        'store_id',
        'type',
        'amount',
        'store_pool_id',
        'reverses_entry_id',
        'store_daily_reserve_id',
        'reason',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Reserve entries cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Reserve entries cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public static function balanceFor(Store|int $store): string
    {
        $id = $store instanceof Store ? $store->id : $store;

        return number_format(
            (float) static::query()->where('store_id', $id)->sum('amount'),
            2,
            '.',
            ''
        );
    }

    /** Exact balance for overdraft checks (bcmath, no float rounding). */
    public static function exactBalanceFor(int $storeId): string
    {
        $total = '0.00';

        foreach (static::query()->where('store_id', $storeId)->pluck('amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $total;
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(StorePool::class, 'store_pool_id');
    }

    public function dailyReserve(): BelongsTo
    {
        return $this->belongsTo(StoreDailyReserve::class, 'store_daily_reserve_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
