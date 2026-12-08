<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ArbitrageKycView extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ArbitrageKycSubmission::class, 'arbitrage_kyc_submission_id');
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewed_by');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('KYC view logs are append-only.'));
        static::deleting(fn () => throw new LogicException('KYC view logs are append-only.'));
    }
}
