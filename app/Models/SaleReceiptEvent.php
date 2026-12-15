<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only record of receipt emails. Stores only a masked address, never the full one. */
#[Fillable([
    'stock_sale_id',
    'event_type',
    'recipient_type',
    'recipient_masked',
    'actor_id',
    'details',
])]
class SaleReceiptEvent extends Model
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
            throw new LogicException('Receipt events are append-only.');
        });

        static::deleting(function (): void {
            throw new LogicException('Receipt events cannot be deleted.');
        });
    }

    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', trim($email), 2), 2, '');

        return substr($local, 0, 1).'***@'.$domain;
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(StockSale::class, 'stock_sale_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
