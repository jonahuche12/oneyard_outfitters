<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'min_amount',
    'reward_amount',
    'is_active',
    'created_by',
])]
class RewardTier extends Model
{
    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'reward_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function audits(): HasMany
    {
        return $this->hasMany(RewardTierAudit::class)->orderBy('id');
    }
}
