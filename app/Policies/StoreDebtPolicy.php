<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreStaff;
use App\Models\User;

class StoreDebtPolicy
{
    /** Gate::authorize('viewStore', [StoreDebt::class, $store]) */
    public function viewStore(User $user, Store $store): bool
    {
        return $this->canSeeAll($user)
            || ($store->is_active && $this->isActiveMemberOf($user, $store->id));
    }

    public function view(User $user, StoreDebt $debt): bool
    {
        return $this->canSeeAll($user) || $this->isActiveMemberOf($user, $debt->store_id);
    }

    /** Gate::authorize('create', [StoreDebt::class, $store]): the active coordinator only. */
    public function create(User $user, Store $store): bool
    {
        return $user->is_active
            && $store->is_active
            && $this->isActiveCoordinatorOf($user, $store->id);
    }

    public function recordPayment(User $user, StoreDebt $debt): bool
    {
        return $debt->status === StoreDebt::STATUS_OPEN && $this->coordinatesActiveStore($user, $debt);
    }

    public function cancel(User $user, StoreDebt $debt): bool
    {
        return $debt->status === StoreDebt::STATUS_OPEN && $this->coordinatesActiveStore($user, $debt);
    }

    public function addAmount(User $user, StoreDebt $debt): bool
    {
        return $debt->status === StoreDebt::STATUS_OPEN && $this->coordinatesActiveStore($user, $debt);
    }

    private function coordinatesActiveStore(User $user, StoreDebt $debt): bool
    {
        return $user->is_active
            && (bool) $debt->store?->is_active
            && $this->isActiveCoordinatorOf($user, $debt->store_id);
    }

    private function canSeeAll(User $user): bool
    {
        return $user->is_active
            && ($user->hasPermission(StoreCreditOfferPolicy::MANAGE_PERMISSION)
                || $user->hasPermission(StoreCreditOfferPolicy::VIEW_PERMISSION));
    }

    private function isActiveCoordinatorOf(User $user, int $storeId): bool
    {
        return $user->is_active
            && StoreStaff::query()
                ->active()
                ->where('user_id', $user->id)
                ->where('store_id', $storeId)
                ->where('role', StoreStaff::ROLE_COORDINATOR)
                ->exists();
    }

    private function isActiveMemberOf(User $user, int $storeId): bool
    {
        return $user->is_active
            && StoreStaff::query()
                ->active()
                ->where('user_id', $user->id)
                ->where('store_id', $storeId)
                ->whereIn('role', [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT])
                ->exists();
    }
}
