<?php

namespace App\Policies;

use App\Models\ArbitragePrincipalWithdrawal;
use App\Models\User;

class ArbitragePrincipalWithdrawalPolicy
{
    public const VIEW = 'arbitrage.view';
    public const RELEASE = 'arbitrage.principal.release';

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::VIEW);
    }

    public function cancel(User $user, ArbitragePrincipalWithdrawal $withdrawal): bool
    {
        return $user->is_active
            && $withdrawal->user_id === $user->id
            && $withdrawal->isOpen();
    }

    public function release(User $user, ArbitragePrincipalWithdrawal $withdrawal): bool
    {
        return $user->is_active
            && $user->hasPermission(self::RELEASE)
            && $withdrawal->user_id !== $user->id
            && $withdrawal->isOpen();
    }
}
