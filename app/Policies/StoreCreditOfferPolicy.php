<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;

class StoreCreditOfferPolicy
{
    public const MANAGE_PERMISSION = 'stores.credit.manage';
    public const VIEW_PERMISSION = 'stores.credit.view';

    public function viewAny(User $user): bool
    {
        return $this->canManage($user) || $this->canView($user);
    }

    /** Gate::authorize('viewStore', [StoreCreditOffer::class, $store]) */
    public function viewStore(User $user, Store $store): bool
    {
        return $this->canManage($user)
            || $this->canView($user)
            || ($store->is_active && $this->isActiveMemberOf($user, $store->id));
    }

    public function view(User $user, StoreCreditOffer $offer): bool
    {
        return $this->canManage($user)
            || $this->canView($user)
            || $this->isActiveMemberOf($user, $offer->store_id);
    }

    /** Gate::authorize('create', [StoreCreditOffer::class, $store]) */
    public function create(User $user, Store $store): bool
    {
        return $user->is_active
            && $store->is_active
            && $this->isActiveMemberOf($user, $store->id);
    }

    public function resend(User $user, StoreCreditOffer $offer): bool
    {
        return $offer->status === StoreCreditOffer::STATUS_AWAITING_PERSON
            && $this->isActiveStoreMember($user, $offer);
    }

    public function approve(User $user, StoreCreditOffer $offer): bool
    {
        return $offer->status === StoreCreditOffer::STATUS_SUBMITTED
            && $this->canActAsManagerOn($user, $offer)
            && (bool) $offer->store?->is_active;
    }

    public function reject(User $user, StoreCreditOffer $offer): bool
    {
        return $offer->status === StoreCreditOffer::STATUS_SUBMITTED
            && $this->canActAsManagerOn($user, $offer);
    }

    public function dispatch(User $user, StoreCreditOffer $offer): bool
    {
        return $offer->status === StoreCreditOffer::STATUS_APPROVED
            && $this->canActAsManagerOn($user, $offer)
            && (bool) $offer->store?->is_active;
    }

    public function cancel(User $user, StoreCreditOffer $offer): bool
    {
        if (! in_array($offer->status, [
            StoreCreditOffer::STATUS_AWAITING_PERSON,
            StoreCreditOffer::STATUS_SUBMITTED,
        ], true)) {
            return false;
        }

        return $user->is_active
            && ($offer->created_by === $user->id || $this->canManage($user));
    }

    /** Address and contact details: managers and the offer's own store staff, not finance viewers. */
    public function viewPersonalDetails(User $user, StoreCreditOffer $offer): bool
    {
        return $this->canManage($user) || $this->isActiveMemberOf($user, $offer->store_id);
    }

    /** The dispatch receipt is proof of a bank transfer: managers and viewers only, not store staff. */
    public function viewReceipt(User $user, StoreCreditOffer $offer): bool
    {
        return $this->canManage($user) || $this->canView($user);
    }

    /** Another advance to the same person: only while a dispatched offer is still outstanding. */
    public function topUp(User $user, StoreCreditOffer $offer): bool
    {
        return $offer->status === StoreCreditOffer::STATUS_DISPATCHED
            && $this->isActiveStoreMember($user, $offer);
    }

    public function recordRepayment(User $user, StoreCreditOffer $offer): bool
    {
        return $offer->status === StoreCreditOffer::STATUS_DISPATCHED
            && $this->isActiveStoreMember($user, $offer);
    }

    /** Managers may never approve or dispatch for a store they staff. */
    private function canActAsManagerOn(User $user, StoreCreditOffer $offer): bool
    {
        return $this->canManage($user)
            && ! $this->isActiveMemberOf($user, $offer->store_id);
    }

    private function isActiveStoreMember(User $user, StoreCreditOffer $offer): bool
    {
        return $user->is_active
            && (bool) $offer->store?->is_active
            && $this->isActiveMemberOf($user, $offer->store_id);
    }

    private function canManage(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::MANAGE_PERMISSION);
    }

    private function canView(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::VIEW_PERMISSION);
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
