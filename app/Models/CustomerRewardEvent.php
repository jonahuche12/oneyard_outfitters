<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'customer_reward_id',
    'actor_id',
    'event_type',
    'details',
])]
class CustomerRewardEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Reward events are append-only.');
        });

        static::deleting(function (): void {
            throw new LogicException('Reward events cannot be deleted.');
        });
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(CustomerReward::class, 'customer_reward_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
