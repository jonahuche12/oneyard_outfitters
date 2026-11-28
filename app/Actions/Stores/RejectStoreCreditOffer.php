<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class RejectStoreCreditOffer
{
    public function execute(User $actor, StoreCreditOffer $offer, array $data): StoreCreditOffer
    {
        $validated = Validator::make($data, [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $offer, $validated): StoreCreditOffer {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            Store::query()->lockForUpdate()->findOrFail($offer->store_id);
            $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($offer->id);

            // Policy: submitted, manager permission, not staff of this store.
            Gate::forUser($lockedActor)->authorize('reject', $locked);

            $reason = trim($validated['reason']);

            $locked->forceFill([
                'status' => StoreCreditOffer::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'token_hash' => null, // the link stops working
            ])->save();

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'rejected',
                'details' => ['reason' => $reason],
            ]);

            return $locked;
        });
    }
}
