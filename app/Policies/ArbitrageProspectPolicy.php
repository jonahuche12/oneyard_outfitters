<?php

namespace App\Policies;

use App\Models\ArbitrageProspect;
use App\Models\User;

class ArbitrageProspectPolicy
{
    public const MANAGE = 'arbitrage.prospects.manage';

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::MANAGE);
    }

    public function convert(User $user, ArbitrageProspect $prospect): bool
    {
        return $this->viewAny($user) && $prospect->status === ArbitrageProspect::STATUS_NEW;
    }

    public function reject(User $user, ArbitrageProspect $prospect): bool
    {
        return $this->convert($user, $prospect);
    }
}
