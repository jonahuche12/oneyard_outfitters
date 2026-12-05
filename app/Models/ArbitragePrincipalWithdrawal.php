<?php

namespace App\Models;

use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A partner's notice to withdraw principal. Principal keeps earning until the
 * release, which is allowed only on or after matures_on (Lagos date).
 */
class ArbitragePrincipalWithdrawal extends Model
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_RELEASED = 'released';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'amount',
        'status',
        'is_open_slot',
        'requested_on',
        'matures_on',
        'requested_by',
        'released_by',
        'released_at',
        'release_reference',
        'principal_entry_id',
        'wallet_entry_id',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'requested_on' => 'date',
            'matures_on' => 'date',
            'released_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_REQUESTED;
    }

    /** Whole Lagos days until maturity; 0 on or after the maturity date. */
    public function daysRemaining(): int
    {
        $today = Carbon::parse(StoreBusinessDay::today())->startOfDay();
        $days = (int) $today->diffInDays($this->matures_on->copy()->startOfDay(), false);

        return max(0, $days);
    }

    public function isMature(): bool
    {
        return $this->daysRemaining() === 0;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function principalEntry(): BelongsTo
    {
        return $this->belongsTo(ArbitragePrincipalEntry::class, 'principal_entry_id');
    }

    public function walletEntry(): BelongsTo
    {
        return $this->belongsTo(StaffWalletEntry::class, 'wallet_entry_id');
    }
}
