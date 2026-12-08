<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArbitragePartner extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CLOSED = 'closed';

    /** Share of each credited payout that may be reinvested automatically (0 = off). */
    public const AUTO_REINVEST_PERCENTS = [25, 50, 75, 100];

    protected $fillable = [
        'user_id',
        'status',
        'terms_version',
        'terms_accepted_at',
        'auto_reinvest_percent',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'terms_accepted_at' => 'datetime',
            'auto_reinvest_percent' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(ArbitrageDeposit::class, 'user_id', 'user_id');
    }
}
