<?php

namespace App\Actions\Stores;

use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CancelStoreCreditOffer
{
    public function execute(User $actor, StoreCreditOffer $offer, array $data): StoreCreditOffer
    {
        $validated = Validator::make($data, [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $offer, $validated): StoreCreditOffer {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($offer->id);

            // Policy: creator or manager, only while awaiting the person or submitted.
            Gate::forUser($lockedActor)->authorize('cancel', $locked);

            $reason = trim($validated['reason']);

            $locked->forceFill([
                'status' => StoreCreditOffer::STATUS_CANCELLED,
                'cancellation_reason' => $reason,
                'token_hash' => null, // the link stops working
            ])->save();

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'cancelled',
                'details' => ['reason' => $reason],
            ]);

            return $locked;
        });
    }
}
