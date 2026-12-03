<?php

namespace App\Policies;

use App\Models\ArbitragePartner;
use App\Models\User;

class ArbitragePartnerPolicy
{
    public const PARTNER = 'arbitrage.partner';
    public const VIEW = 'arbitrage.view';
    public const MANAGE = 'arbitrage.partners.manage';

    /** Called as: Gate::authorize('area', ArbitragePartner::class). */
    public function area(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::PARTNER);
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::VIEW);
    }

    public function view(User $user, ArbitragePartner $partner): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission(self::VIEW)) {
            return true;
        }

        return $user->hasPermission(self::PARTNER) && $partner->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::MANAGE);
    }

    /** A manager can never change their own partner profile. */
    public function update(User $user, ArbitragePartner $partner): bool
    {
        return $user->is_active
            && $user->hasPermission(self::MANAGE)
            && $partner->user_id !== $user->id;
    }
}
