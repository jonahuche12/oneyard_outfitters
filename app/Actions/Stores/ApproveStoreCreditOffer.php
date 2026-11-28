<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\User;
use App\Support\Stores\StoreCreditCapCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApproveStoreCreditOffer
{
    public function execute(User $actor, StoreCreditOffer $offer): StoreCreditOffer
    {
        return DB::transaction(function () use ($actor, $offer): StoreCreditOffer {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            // Same lock order as offer creation, sales and the public submit: store, then offer.
            $store = Store::query()->lockForUpdate()->findOrFail($offer->store_id);
            $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($offer->id);

            // Policy: submitted, manager permission, not staff of this store, store active.
            Gate::forUser($lockedActor)->authorize('approve', $locked);

            $credit = app(StoreCreditCapCalculator::class);

            if (bccomp((string) $locked->amount, $credit->capRoom($store, $locked->id), 2) > 0) {
                throw ValidationException::withMessages([
                    'offer' => 'Approving this offer would take the store over its credit limit.',
                ]);
            }

            if (bccomp((string) $locked->amount, $credit->personRoom($locked->phone_normalized, $locked->id), 2) > 0) {
                throw ValidationException::withMessages([
                    'offer' => 'Approving this offer would take this person over the per-person credit limit.',
                ]);
            }

            $locked->forceFill([
                'status' => StoreCreditOffer::STATUS_APPROVED,
                'approved_by' => $lockedActor->id,
                'approved_at' => now(),
            ])->save();

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'approved',
                'details' => ['amount' => (string) $locked->amount],
            ]);

            return $locked;
        });
    }
}
