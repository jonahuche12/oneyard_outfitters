<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only log of every change to a partner's automatic reinvestment setting. */
class ArbitrageReinvestSetting extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'old_percent', 'new_percent', 'changed_by', 'terms_version'];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Reinvestment setting changes cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Reinvestment setting changes cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return ['old_percent' => 'integer', 'new_percent' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
