<?php

namespace App\Actions\Stores;

use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ResendStoreCreditOffer
{
    /**
     * Issues a fresh link (the old one stops working) and clears last_sent_at so
     * the email job will send. The caller queues SendStoreCreditOfferEmail.
     *
     * @return array{offer: StoreCreditOffer, token: string}
     */
    public function execute(User $actor, StoreCreditOffer $offer): array
    {
        return DB::transaction(function () use ($actor, $offer): array {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($offer->id);

            // Policy: active store member, active store, offer still awaiting the person.
            Gate::forUser($lockedActor)->authorize('resend', $locked);

            $rawToken = Str::random(48);

            $locked->forceFill([
                'token_hash' => CreateStoreCreditOffer::hash($rawToken),
                'token_expires_at' => now()->addDays((int) config('stores.credit_link_days')),
                'last_sent_at' => null,
            ])->save();

            StoreCreditEvent::query()->create([
                'store_credit_offer_id' => $locked->id,
                'actor_id' => $lockedActor->id,
                'event_type' => 'resent',
                'details' => ['token_expires_at' => $locked->token_expires_at->toIso8601String()],
            ]);

            return ['offer' => $locked, 'token' => $rawToken];
        });
    }
}
