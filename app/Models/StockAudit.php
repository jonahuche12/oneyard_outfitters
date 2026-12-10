<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable([
    'stock_item_id',
    'store_id',
    'expected_quantity',
    'counted_quantity',
    'variance',
    'tolerance',
    'result',
    'due_reason',
    'note',
    'audited_by',
    'audited_at',
    'business_date',
    'redoes_audit_id',
    'redo_reason',
])]
class StockAudit extends Model
{
    public const RESULT_PASS = 'pass';
    public const RESULT_FAIL = 'fail';

    public const RESULTS = [self::RESULT_PASS, self::RESULT_FAIL];

    public const REASON_INTERVAL = 'interval';
    public const REASON_HALF_LIFE = 'half_life';
    public const REASON_AFTER_FAILURE = 'after_failure';

    public const REASONS = [
        self::REASON_INTERVAL,
        self::REASON_HALF_LIFE,
        self::REASON_AFTER_FAILURE,
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Stock audits are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Stock audits are append-only.');
        });
    }

    protected function casts(): array
    {
        return [
            'expected_quantity' => 'decimal:3',
            'counted_quantity' => 'decimal:3',
            'variance' => 'decimal:3',
            'tolerance' => 'decimal:3',
            'audited_at' => 'datetime',
            'business_date' => 'date',
        ];
    }

    public function passed(): bool
    {
        return $this->result === self::RESULT_PASS;
    }

    /** Counted more than the ledger expected. Passes, but is flagged for review. */
    public function isSurplus(): bool
    {
        return bccomp((string) $this->variance, '0', 3) === 1;
    }

    /** Units short of the ledger balance (0 when there is no shortage). */
    public function shortage(): string
    {
        return bccomp((string) $this->variance, '0', 3) === -1
            ? ltrim((string) $this->variance, '-')
            : '0.000';
    }

    public static function redoWindowHours(): int
    {
        return max(1, (int) config('stores.audit_redo_hours', 48));
    }

    /** Audits that have not been superseded by a redo. */
    public function scopeCurrent($query)
    {
        return $query->whereNotExists(function ($sub) {
            $sub->select(DB::raw(1))
                ->from('stock_audits as r')
                ->whereColumn('r.redoes_audit_id', 'stock_audits.id');
        });
    }

    /** Strict elapsed time since the audit was recorded. */
    public function redoWindowEndsAt(): \Carbon\CarbonInterface
    {
        return $this->audited_at->copy()->addHours(self::redoWindowHours());
    }

    public function withinRedoWindow(): bool
    {
        return now()->lessThan($this->redoWindowEndsAt());
    }

    /** The audit that replaced this one, if any. */
    public function redone(): HasOne
    {
        return $this->hasOne(self::class, 'redoes_audit_id');
    }

    /** The audit this one replaced, if this is a redo. */
    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'redoes_audit_id');
    }

    public function isRedo(): bool
    {
        return $this->redoes_audit_id !== null;
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audited_by');
    }
}
