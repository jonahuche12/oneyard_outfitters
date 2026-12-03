<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitragePartner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** A partner accepts the current partnership terms on their own profile. */
class AcceptArbitrageTerms
{
    public function execute(User $user): ArbitragePartner
    {
        Gate::forUser($user)->authorize('area', ArbitragePartner::class);

        return DB::transaction(function () use ($user) {
            $partner = ArbitragePartner::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $partner || $partner->status !== ArbitragePartner::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'partner' => 'This account is not an active arbitrage partner.',
                ]);
            }

            $version = (string) config('arbitrage.terms_version');

            if ($partner->terms_version === $version && $partner->terms_accepted_at !== null) {
                return $partner;
            }

            $partner->update([
                'terms_version' => $version,
                'terms_accepted_at' => now(),
            ]);

            return $partner->fresh();
        });
    }
}
