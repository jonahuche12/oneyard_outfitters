<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreDebt extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_CANCELLED = 'cancelled';

    protected $guarded = [];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'account_number' => 'encrypted',
            'settled_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function payments(): HasMany { return $this->hasMany(StoreDebtPayment::class); }
    public function events(): HasMany { return $this->hasMany(StoreDebtEvent::class); }

    public function paidAmount(): string
    {
        $total = '0.00';
        foreach ($this->payments()->get(['amount']) as $payment) {
            $total = bcadd($total, (string) $payment->amount, 2);
        }

        return $total;
    }

    public function outstandingAmount(): string
    {
        $left = bcsub((string) $this->amount, $this->paidAmount(), 2);

        return bccomp($left, '0', 2) < 0 ? '0.00' : $left;
    }
}
