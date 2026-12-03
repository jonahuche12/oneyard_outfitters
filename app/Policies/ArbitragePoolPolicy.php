<?php

namespace App\Policies;

use App\Models\User;

class ArbitragePoolPolicy
{
    public const VIEW = 'arbitrage.view';
    public const FINALIZE = 'arbitrage.pools.finalize';

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::VIEW);
    }

    /**
     * Called as: Gate::authorize('finalize', ArbitragePool::class).
     * The "not a partner with a share in this pool" rule needs the cycle's
     * principal, so the finalize action enforces it.
     */
    public function finalize(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::FINALIZE);
    }
}
