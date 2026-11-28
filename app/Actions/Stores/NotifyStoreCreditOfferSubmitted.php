<?php

namespace App\Actions\Stores;

use App\Jobs\SendStoreCreditOfferSubmittedNotice;
use App\Models\StoreCreditOffer;

class NotifyStoreCreditOfferSubmitted
{
    /**
     * Queue a "ready for approval" notice to each eligible admin. Recipients are the
     * same people as the creation notice: active holders of stores.credit.manage who
     * do not staff the store.
     */
    public function execute(StoreCreditOffer $offer): void
    {
        foreach (app(NotifyStoreCreditOfferCreated::class)->adminRecipients($offer) as $admin) {
            SendStoreCreditOfferSubmittedNotice::dispatch($offer, $admin);
        }
    }
}
