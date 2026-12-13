<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'stock_sale_id',
    'store_id',
    'customer_id',
    'recorded_by',
    'phone',
    'sale_amount',
    'reward_amount',
    'tier_min_amount',
    'status',
    'needs_review_at',
    'review_reason',
    'claim_token_hash',
    'claim_expires_at',
    'sent_at',
    'claimed_at',
    'product_type',
    'network',
    'data_plan_code',
    'vendor_reference',
    'delivered_at',
    'failure_reason',
    'cancel_reason',
])]
class CustomerReward extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_DELIVERING = 'delivering';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNKNOWN = 'unknown';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    public const PRODUCT_AIRTIME = 'airtime';
    public const PRODUCT_DATA = 'data';

    protected $hidden = ['claim_token_hash'];

    protected function casts(): array
    {
        return [
            'sale_amount' => 'decimal:2',
            'reward_amount' => 'decimal:2',
            'tier_min_amount' => 'decimal:2',
            'needs_review_at' => 'datetime',
            'claim_expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'claimed_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(StockSale::class, 'stock_sale_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CustomerRewardEvent::class)->orderBy('id');
    }
}
