<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;

class StorePoolPolicy
{
    public const FINALIZE_PERMISSION = 'stores.pools.finalize';
    public const SPEND_PERMISSION = 'stores.reserve.spend';

    /**
     * Called as: Gate::authorize('view', [StorePool::class, $store]).
     * Finalizers see any store's pool; the store's active coordinator sees their own.
     */
    public function view(User $user, Store $store): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission(self::FINALIZE_PERMISSION)) {
            return true;
        }

        return StoreStaff::query()
            ->active()
            ->where('store_id', $store->id)
            ->where('user_id', $user->id)
            ->where('role', StoreStaff::ROLE_COORDINATOR)
            ->exists();
    }

    /** Called as: Gate::authorize('finalize', [StorePool::class, $store]). */
    public function finalize(User $user, Store $store): bool
    {
        return $user->is_active
            && $store->is_active
            && $user->hasPermission(self::FINALIZE_PERMISSION);
    }

    /** Called as: Gate::allows('spendReserve', [StorePool::class, $store]). */
    public function spendReserve(User $user, Store $store): bool
    {
        return $user->is_active
            && $store->is_active
            && $user->hasPermission(self::SPEND_PERMISSION)
            && ! StoreStaff::query()->active()
                ->where('store_id', $store->id)->where('user_id', $user->id)->exists();
    }

    /** Reversal only restores balance, so an inactive store is allowed. */
    public function reverseReserve(User $user, Store $store): bool
    {
        return $user->is_active
            && $user->hasPermission(self::SPEND_PERMISSION)
            && ! StoreStaff::query()->active()
                ->where('store_id', $store->id)->where('user_id', $user->id)->exists();
    }
}
