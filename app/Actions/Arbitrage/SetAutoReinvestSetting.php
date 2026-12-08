<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitragePartner;
use App\Models\ArbitrageReinvestSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Lets a partner choose how much of each pool payout is reinvested
 * automatically (0 = off). Only the partner can change their own setting.
 * Turning it off is always allowed; turning it on needs the feature enabled,
 * an active profile and the current terms accepted. Applies from the next
 * finalization and is logged on every change.
 */
class SetAutoReinvestSetting
{
    public function execute(User $user, int $percent): ArbitragePartner
    {
        Gate::forUser($user)->authorize('area', ArbitragePartner::class);

        if ($percent !== 0 && ! in_array($percent, ArbitragePartner::AUTO_REINVEST_PERCENTS, true)) {
            throw ValidationException::withMessages([
                'percent' => 'Choose 0 (off), 25, 50, 75 or 100 percent.',
            ]);
        }

        return DB::transaction(function () use ($user, $percent) {
            $profile = ArbitragePartner::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $profile) {
                throw ValidationException::withMessages([
                    'partner' => 'This account is not an arbitrage partner.',
                ]);
            }

            $old = (int) $profile->auto_reinvest_percent;

            if ($percent === $old) {
                throw ValidationException::withMessages([
                    'percent' => $old === 0
                        ? 'Automatic reinvestment is already off.'
                        : 'Automatic reinvestment is already set to '.$old.' percent.',
                ]);
            }

            if ($percent > 0) {
                \App\Support\Arbitrage\ArbitrageKycGate::ensure($user);

                if (! config('arbitrage.auto_reinvest_enabled')) {
                    throw ValidationException::withMessages([
                        'percent' => 'Automatic reinvestment is not available yet.',
                    ]);
                }

                if ($profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                    throw ValidationException::withMessages([
                        'partner' => 'This account is not an active arbitrage partner.',
                    ]);
                }

                if ($profile->terms_accepted_at === null
                    || $profile->terms_version !== (string) config('arbitrage.terms_version')) {
                    throw ValidationException::withMessages([
                        'terms' => 'Accept the current partnership terms before turning this on.',
                    ]);
                }
            }

            $profile->update(['auto_reinvest_percent' => $percent]);

            ArbitrageReinvestSetting::query()->create([
                'user_id' => $user->id,
                'old_percent' => $old,
                'new_percent' => $percent,
                'changed_by' => $user->id,
                'terms_version' => $profile->terms_version,
            ]);

            return $profile->fresh();
        });
    }
}
