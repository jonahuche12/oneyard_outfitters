<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'reward_tier_id',
    'actor_id',
    'action',
    'old_values',
    'new_values',
    'reason',
])]
class RewardTierAudit extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Reward tier audits are append-only.');
        });

        static::deleting(function (): void {
            throw new LogicException('Reward tier audits cannot be deleted.');
        });
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(RewardTier::class, 'reward_tier_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
