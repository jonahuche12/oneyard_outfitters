<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ArbitragePool extends Model
{
    protected $fillable = [
        'arbitrage_cycle_id',
        'total_net_profit',
        'rate',
        'pool_amount',
        'total_principal',
        'distributed_amount',
        'remainder_amount',
        'rules_version',
        'elapsed_days',
        'overdue_debts',
        'pool_before_cap',
        'return_cap',
        'excess_amount',
        'cover_ratio',
        'cover_ack_by',
        'cover_ack_reason',
        'snapshot',
        'finalized_by',
        'finalized_at',
    ];

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException('Arbitrage pools cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'total_net_profit' => 'decimal:2',
            'rate' => 'decimal:4',
            'pool_amount' => 'decimal:2',
            'total_principal' => 'decimal:2',
            'distributed_amount' => 'decimal:2',
            'remainder_amount' => 'decimal:2',
            'elapsed_days' => 'integer',
            'overdue_debts' => 'decimal:2',
            'pool_before_cap' => 'decimal:2',
            'return_cap' => 'decimal:2',
            'excess_amount' => 'decimal:2',
            'cover_ratio' => 'decimal:4',
            'snapshot' => 'array',
            'finalized_at' => 'datetime',
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(ArbitrageCycle::class, 'arbitrage_cycle_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(ArbitragePoolShare::class);
    }

    public function companyEntries(): HasMany
    {
        return $this->hasMany(ArbitrageCompanyEntry::class);
    }
}
