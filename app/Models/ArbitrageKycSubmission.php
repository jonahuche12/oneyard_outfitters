<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ArbitrageKycSubmission extends Model
{
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $guarded = ['id'];

    protected $hidden = [
        'bvn', 'bvn_hash', 'nin', 'nin_hash',
        'payout_account_number', 'id_document_path', 'selfie_path',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'bvn' => 'encrypted',
            'nin' => 'encrypted',
            'payout_account_number' => 'encrypted',
            'consented_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'revision' => 'integer',
            'approved_slot' => 'integer',
        ];
    }

    /** One-way lookup value for duplicate detection, keyed by the app key. */
    public static function hashIdentity(string $value): string
    {
        return hash_hmac('sha256', preg_replace('/\s+/', '', $value), (string) config('app.key'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function views(): HasMany
    {
        return $this->hasMany(ArbitrageKycView::class, 'arbitrage_kyc_submission_id');
    }

    protected static function booted(): void
    {
        static::updating(function (self $row) {
            if ($row->getOriginal('status') !== self::STATUS_SUBMITTED) {
                throw new LogicException('A reviewed KYC submission cannot be changed.');
            }

            $allowed = ['status', 'reviewed_by', 'reviewed_at', 'review_reason', 'approved_slot', 'updated_at'];
            if (array_diff(array_keys($row->getDirty()), $allowed) !== []) {
                throw new LogicException('Only review fields of a KYC submission can change.');
            }
        });

        static::deleting(fn () => throw new LogicException('KYC submissions cannot be deleted.'));
    }
}
