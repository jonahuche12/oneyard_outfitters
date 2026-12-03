<?php

namespace App\Policies;

use App\Models\ArbitrageDeposit;
use App\Models\User;

class ArbitrageDepositPolicy
{
    public const PARTNER = 'arbitrage.partner';
    public const VIEW = 'arbitrage.view';
    public const MANAGE = 'arbitrage.partners.manage';
    public const CONFIRM = 'arbitrage.deposits.confirm';

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::VIEW);
    }

    public function view(User $user, ArbitrageDeposit $deposit): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission(self::VIEW)) {
            return true;
        }

        return $user->hasPermission(self::PARTNER) && $deposit->user_id === $user->id;
    }

    /** Called as: Gate::authorize('submitOwn', ArbitrageDeposit::class). */
    public function submitOwn(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::PARTNER);
    }

    /** Called as: Gate::authorize('submitFor', [ArbitrageDeposit::class, $partnerUser]). */
    public function submitFor(User $user, User $partner): bool
    {
        return $user->is_active
            && $user->hasPermission(self::MANAGE)
            && $partner->id !== $user->id;
    }

    public function confirm(User $user, ArbitrageDeposit $deposit): bool
    {
        return $this->canReview($user, $deposit);
    }

    public function reject(User $user, ArbitrageDeposit $deposit): bool
    {
        return $this->canReview($user, $deposit);
    }

    /** Pending only; never the owner and never whoever submitted it. */
    private function canReview(User $user, ArbitrageDeposit $deposit): bool
    {
        return $user->is_active
            && $user->hasPermission(self::CONFIRM)
            && $deposit->status === ArbitrageDeposit::STATUS_PENDING
            && $deposit->user_id !== $user->id
            && $deposit->submitted_by !== $user->id;
    }
}
