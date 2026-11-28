<?php

namespace App\Actions\Stores;

use App\Jobs\SendStoreCreditOfferAdminNotice;
use App\Jobs\SendStoreCreditOfferEmail;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Support\Collection;

class NotifyStoreCreditOfferCreated
{
    /**
     * Queue the offer email to the person and a notice to each eligible admin.
     * Mail problems never affect the offer; the jobs retry on their own.
     */
    public function execute(StoreCreditOffer $offer, string $rawToken): void
    {
        SendStoreCreditOfferEmail::dispatch($offer, $rawToken);

        foreach ($this->adminRecipients($offer) as $admin) {
            SendStoreCreditOfferAdminNotice::dispatch($offer, $admin);
        }
    }

    /** Active holders of stores.credit.manage who do not staff this store. */
    public function adminRecipients(StoreCreditOffer $offer): Collection
    {
        $storeStaffIds = StoreStaff::query()
            ->active()
            ->where('store_id', $offer->store_id)
            ->pluck('user_id');

        return User::query()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->whereNotIn('id', $storeStaffIds)
            ->whereHas('roles.permissions', fn ($q) => $q->where('slug', StoreCreditOfferPolicy::MANAGE_PERMISSION))
            ->get();
    }
}
