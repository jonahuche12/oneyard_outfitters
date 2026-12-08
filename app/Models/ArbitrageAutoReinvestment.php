<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One automatic reinvestment attempt for one pool share. Append-only; the
 * unique share key means a repeated run can never reinvest the same share twice.
 */
class ArbitrageAutoReinvestment extends Model
{
    public const UPDATED_AT = null;

    public const STATUS_DONE = 'done';
    public const STATUS_SKIPPED = 'skipped';

    public const SKIP_BELOW_MINIMUM = 'below_minimum';
    public const SKIP_TERMS_OUTDATED = 'terms_outdated';
    public const SKIP_PROFILE_INACTIVE = 'profile_inactive';
    public const SKIP_NO_BALANCE = 'no_balance';
    public const SKIP_ERROR = 'error';
    public const SKIP_KYC_REQUIRED = 'kyc_required';

    protected $fillable = [
        'arbitrage_pool_share_id',
        'user_id',
        'percent',
        'share_amount',
        'amount',
        'status',
        'skip_reason',
        'wallet_entry_id',
        'principal_entry_id',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Automatic reinvestment records cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Automatic reinvestment records cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'percent' => 'integer',
            'share_amount' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function share(): BelongsTo
    {
        return $this->belongsTo(ArbitragePoolShare::class, 'arbitrage_pool_share_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function walletEntry(): BelongsTo
    {
        return $this->belongsTo(StaffWalletEntry::class, 'wallet_entry_id');
    }

    public function principalEntry(): BelongsTo
    {
        return $this->belongsTo(ArbitragePrincipalEntry::class, 'principal_entry_id');
    }
}
