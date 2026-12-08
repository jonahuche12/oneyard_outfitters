<?php

namespace App\Actions\Arbitrage;

use App\Actions\Earnings\RequestStaffWithdrawal;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\StaffWalletEntry;
use App\Models\StaffWithdrawal;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Moves part of a partner's earnings into principal. The wallet is debited at
 * once (principal_reinvest) and a principal entry is written with
 * effective_after = today (Lagos), so it counts from the next cycle that starts
 * after today. The amount is capped by the available wallet balance (open
 * withdrawals already subtracted) and by earnings that came from arbitrage
 * pools, so other wallet money cannot be turned into principal. Not cancellable.
 *
 * @return array{wallet_entry: StaffWalletEntry, principal_entry: ArbitragePrincipalEntry}
 */
class ReinvestArbitrageEarnings
{
    public function execute(User $user, string $amount): array
    {
        Gate::forUser($user)->authorize('area', ArbitragePartner::class);

        $cents = RequestStaffWithdrawal::parseCents($amount);
        $minimumCents = (int) round(((float) config('arbitrage.reinvest_minimum', 1000)) * 100);

        if ($cents < $minimumCents) {
            throw ValidationException::withMessages([
                'amount' => 'The minimum to reinvest is NGN '.number_format($minimumCents / 100, 2).'.',
            ]);
        }

        return DB::transaction(function () use ($user, $cents) {
            // Same lock the withdrawal request takes, so the two cannot race.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $profile = ArbitragePartner::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'partner' => 'This account is not an active arbitrage partner.',
                ]);
            }

            if ($profile->terms_accepted_at === null
                || $profile->terms_version !== (string) config('arbitrage.terms_version')) {
                throw ValidationException::withMessages([
                    'terms' => 'Accept the current partnership terms before reinvesting.',
                ]);
            }

            \App\Support\Arbitrage\ArbitrageKycGate::ensure($user);

            $earned = '0.00';
            foreach (StaffWalletEntry::query()
                ->where('user_id', $user->id)
                ->whereIn('type', [StaffWalletEntry::TYPE_PARTNER_PROFIT, StaffWalletEntry::TYPE_PRINCIPAL_REINVEST])
                ->pluck('amount') as $entryAmount) {
                $earned = bcadd($earned, (string) $entryAmount, 2);
            }

            $earnedCents = (int) bcmul($earned, '100', 0);
            $availableCents = StaffWithdrawal::availableCents($user->id);
            $capCents = max(0, min($earnedCents, $availableCents));

            if ($cents > $capCents) {
                throw ValidationException::withMessages([
                    'amount' => 'You can reinvest at most NGN '.number_format($capCents / 100, 2)
                        .' (earnings from arbitrage pools that are not already reserved for a withdrawal).',
                ]);
            }

            $value = bcdiv((string) $cents, '100', 2);

            $wallet = StaffWalletEntry::query()->create([
                'user_id' => $user->id,
                'type' => StaffWalletEntry::TYPE_PRINCIPAL_REINVEST,
                'amount' => bcsub('0.00', $value, 2),
                'reason' => 'Reinvested into arbitrage principal',
                'created_by' => $user->id,
            ]);

            $principal = ArbitragePrincipalEntry::query()->create([
                'user_id' => $user->id,
                'type' => ArbitragePrincipalEntry::TYPE_REINVEST,
                'amount' => $value,
                'effective_after' => StoreBusinessDay::today(),
                'wallet_entry_id' => $wallet->id,
                'reason' => 'Reinvested earnings',
                'created_by' => $user->id,
            ]);

            return ['wallet_entry' => $wallet, 'principal_entry' => $principal];
        });
    }
}
