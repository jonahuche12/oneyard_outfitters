<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only principal ledger. A cycle counts an entry only when
 * effective_after is before that cycle's first business date.
 */
class ArbitragePrincipalEntry extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_DEPOSIT = 'deposit';
    public const TYPE_REINVEST = 'reinvest';
    public const TYPE_RELEASE = 'release';

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'effective_after',
        'arbitrage_deposit_id',
        'wallet_entry_id',
        'reason',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Principal entries cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Principal entries cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_after' => 'date',
        ];
    }

    /** Principal that counts for a cycle whose first business date is $date (Y-m-d). */
    public static function principalBefore(int $userId, string $date): string
    {
        $total = '0.00';

        foreach (static::query()
            ->where('user_id', $userId)
            ->whereDate('effective_after', '<', $date)
            ->pluck('amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $total;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(ArbitrageDeposit::class, 'arbitrage_deposit_id');
    }

    public function walletEntry(): BelongsTo
    {
        return $this->belongsTo(StaffWalletEntry::class, 'wallet_entry_id');
    }
}
