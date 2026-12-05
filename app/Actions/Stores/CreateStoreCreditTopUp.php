<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Another advance to a person who already has a dispatched offer. It is a new
 * offer (own link, consent, approval, dispatch) linked to the original, so the
 * cap and per-person limit are checked by the normal creation path.
 */
class CreateStoreCreditTopUp
{
    /** @return array{offer: StoreCreditOffer, token: string} */
    public function execute(User $actor, StoreCreditOffer $parent, array $data): array
    {
        return DB::transaction(function () use ($actor, $parent, $data): array {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $store = Store::query()->lockForUpdate()->findOrFail($parent->store_id);
            $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($parent->id);

            Gate::forUser($lockedActor)->authorize('topUp', $locked);

            if (bccomp($locked->outstandingAmount(), '0', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'This offer has nothing outstanding to top up.']);
            }

            $result = app(CreateStoreCreditOffer::class)->execute($lockedActor, $store, [
                'person_name' => $locked->person_name,
                'person_phone' => $locked->person_phone,
                'person_email' => $locked->person_email,
                'amount' => $data['amount'] ?? null,
                'commission_percent' => $data['commission_percent'] ?? null,
                'due_date' => $data['due_date'] ?? null,
            ]);

            $rootId = $locked->parent_offer_id ?? $locked->id;
            $result['offer']->forceFill(['parent_offer_id' => $rootId])->save();

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'topup_created',
                'details' => ['new_offer_id' => $result['offer']->id, 'amount' => (string) $result['offer']->amount],
            ]);

            return $result;
        });
    }
}
