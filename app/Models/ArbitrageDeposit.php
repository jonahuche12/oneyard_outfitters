<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ArbitrageDeposit extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_FAILED = 'failed';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_CASH = 'cash';
    public const METHOD_PAYSTACK = 'paystack';

    protected $fillable = [
        'user_id',
        'amount',
        'method',
        'reference',
        'proof_path',
        'status',
        'submitted_by',
        'reviewed_by',
        'reviewed_at',
        'reject_reason',
        'effective_after',
        'access_code',
        'authorization_url',
        'gateway_transaction_id',
        'paid_at',
        'gateway_message',
    ];

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException('Deposits cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'effective_after' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
