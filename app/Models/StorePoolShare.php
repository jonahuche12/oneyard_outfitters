<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only: a finalized share is never edited; corrections are wallet reversals. */
class StorePoolShare extends Model
{
    public const UPDATED_AT = null;

    public const ROLE_COORDINATOR = 'coordinator';
    public const ROLE_ASSISTANT = 'assistant';

    protected $fillable = ['store_pool_id', 'user_id', 'role', 'points', 'amount'];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Pool shares cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Pool shares cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return ['points' => 'decimal:4', 'amount' => 'decimal:2'];
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(StorePool::class, 'store_pool_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
