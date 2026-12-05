<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreCreditOffer extends Model
{
    public const STATUS_AWAITING_PERSON = 'awaiting_person';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_AWAITING_PERSON, self::STATUS_SUBMITTED, self::STATUS_APPROVED,
        self::STATUS_DISPATCHED, self::STATUS_SETTLED, self::STATUS_REJECTED,
        self::STATUS_EXPIRED, self::STATUS_CANCELLED,
    ];

    /** Statuses that count against the store cap (principal). Dispatched counts only while outstanding. */
    public const CAP_STATUSES = [
        self::STATUS_AWAITING_PERSON, self::STATUS_SUBMITTED,
        self::STATUS_APPROVED, self::STATUS_DISPATCHED,
    ];

    protected $guarded = [];

    protected $hidden = ['account_number', 'token_hash'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'repayable_amount' => 'decimal:2',
            'due_date' => 'date',
            'account_number' => 'encrypted',
            'token_expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'consented_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'settled_at' => 'datetime',
            'dispatch_account_snapshot' => 'array',
        ];
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function dispatcher(): BelongsTo { return $this->belongsTo(User::class, 'dispatched_by'); }
    public function events(): HasMany { return $this->hasMany(StoreCreditEvent::class); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_offer_id'); }
    public function topUps(): HasMany { return $this->hasMany(self::class, 'parent_offer_id'); }
    public function repayments(): HasMany { return $this->hasMany(StoreCreditRepayment::class); }

    public function repaidAmount(): string
    {
        $total = '0.00';
        foreach ($this->repayments()->get(['amount']) as $r) {
            $total = bcadd($total, (string) $r->amount, 2);
        }

        return $total;
    }

    public function outstandingAmount(): string
    {
        $left = bcsub((string) $this->repayable_amount, $this->repaidAmount(), 2);

        return bccomp($left, '0', 2) < 0 ? '0.00' : $left;
    }
}
