<?php

namespace App\Policies;

use App\Actions\Stores\ConfirmStoreDailyReserve;
use App\Actions\Stores\SpendStoreReserve;
use App\Models\Store;
use App\Models\StoreDailyReserve;
use App\Models\User;

class StoreDailyReservePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(ConfirmStoreDailyReserve::PERMISSION);
    }

    /** The store's own staff, and anyone who can confirm reserves. */
    public function viewStore(User $user, Store $store): bool
    {
        return $user->is_active
            && ($user->hasPermission(ConfirmStoreDailyReserve::PERMISSION)
                || SpendStoreReserve::isStoreStaff($store->id, $user->id));
    }

    /** Pending only, and never by someone who works in that store. */
    public function confirm(User $user, StoreDailyReserve $reserve): bool
    {
        return $user->is_active
            && $user->hasPermission(ConfirmStoreDailyReserve::PERMISSION)
            && $reserve->isPending()
            && ! SpendStoreReserve::isStoreStaff($reserve->store_id, $user->id);
    }
}
