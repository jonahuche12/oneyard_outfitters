<?php

namespace App\Actions\Arbitrage;

use App\Actions\Earnings\RequestStaffWithdrawal;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\ArbitragePrincipalWithdrawal;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RequestPrincipalWithdrawal
{
    public static function withdrawableCents(int $userId): int
    {
        $total = '0.00';
        foreach (ArbitragePrincipalEntry::query()->where('user_id', $userId)->pluck('amount') as $a) {
            $total = bcadd($total, (string) $a, 2);
        }

        $counted = ArbitragePrincipalEntry::principalBefore($userId, StoreBusinessDay::today());
        $max = bccomp($counted, $total, 2) > 0 ? $total : $counted;

        return max(0, (int) bcmul($max, '100', 0));
    }

    public function execute(User $user, string $amount): ArbitragePrincipalWithdrawal
    {
        Gate::forUser($user)->authorize('area', ArbitragePartner::class);

        $cents = RequestStaffWithdrawal::parseCents($amount);
        $minimumCents = (int) round(((float) config('arbitrage.principal_withdraw_minimum', 1000)) * 100);

        if ($cents < $minimumCents) {
            throw ValidationException::withMessages([
                'amount' => 'The minimum to withdraw is NGN '.number_format($minimumCents / 100, 2).'.',
            ]);
        }

        return DB::transaction(function () use ($user, $cents) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $profile = ArbitragePartner::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['partner' => 'This account is not an active arbitrage partner.']);
            }

            if ($profile->terms_accepted_at === null
                || $profile->terms_version !== (string) config('arbitrage.terms_version')) {
                throw ValidationException::withMessages(['terms' => 'Accept the current partnership terms first.']);
            }

            $open = ArbitragePrincipalWithdrawal::query()
                ->where('user_id', $user->id)
                ->where('status', ArbitragePrincipalWithdrawal::STATUS_REQUESTED)
                ->lockForUpdate()
                ->exists();

            if ($open) {
                throw ValidationException::withMessages([
                    'amount' => 'You already have a principal withdrawal waiting. Cancel it before making another.',
                ]);
            }

            $max = self::withdrawableCents($user->id);

            if ($cents > $max) {
                throw ValidationException::withMessages([
                    'amount' => 'You can withdraw at most NGN '.number_format($max / 100, 2)
                        .' of principal (only principal that already counts can be withdrawn).',
                ]);
            }

            $today = StoreBusinessDay::today();

            return ArbitragePrincipalWithdrawal::query()->create([
                'user_id' => $user->id,
                'amount' => bcdiv((string) $cents, '100', 2),
                'status' => ArbitragePrincipalWithdrawal::STATUS_REQUESTED,
                'is_open_slot' => 1,
                'requested_on' => $today,
                'matures_on' => Carbon::parse($today)
                    ->addDays(max(0, (int) config('arbitrage.principal_notice_days', 30)))
                    ->toDateString(),
                'requested_by' => $user->id,
            ]);
        });
    }
}
