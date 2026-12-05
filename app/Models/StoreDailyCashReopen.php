<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit of a closed business day being reopened.
 */
class StoreDailyCashReopen extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'store_daily_cash_record_id',
        'store_id',
        'reopened_by',
        'reason',
        'previous_closing_cash',
        'previous_closing_bank',
        'previous_closed_by',
        'previous_closed_at',
        'previous_closed_late',
        'previous_close_note',
    ];

    protected function casts(): array
    {
        return [
            'previous_closing_cash' => 'decimal:2',
            'previous_closing_bank' => 'decimal:2',
            'previous_closed_at' => 'datetime',
            'previous_closed_late' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Reopen records are append-only.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Reopen records are append-only.');
        });
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(StoreDailyCashRecord::class, 'store_daily_cash_record_id');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }
}
