<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class ArbitrageCycle extends Model
{
    public const STATUS_FINALIZED = 'finalized';

    protected $fillable = [
        'cycle_number',
        'start_date',
        'end_date',
        'status',
    ];

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException('Arbitrage cycles cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function pool(): HasOne
    {
        return $this->hasOne(ArbitragePool::class);
    }

    public function storeProfits(): HasMany
    {
        return $this->hasMany(ArbitrageCycleStoreProfit::class);
    }
}
