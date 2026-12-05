<?php

namespace App\Support\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\StaffWalletEntry;
use App\Models\StaffWithdrawal;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;

/**
 * Read-only: one partner's principal and reinvestment position, kept apart from
 * the withdrawable wallet balance. Principal counts for a cycle only when its
 * effective_after date is before that cycle's first business date, so the split
 * is measured against the cycle in progress (or today when none has started).
 */
class ArbitragePartnerPosition
{
    public static function forUser(User $user): array
    {
        $today = StoreBusinessDay::today();
        $start = (new ArbitrageCycleBuilder())->next()['from'] ?? $today;

        $total = '0.00';
        foreach (ArbitragePrincipalEntry::query()->where('user_id', $user->id)->pluck('amount') as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }
        $total = self::floor($total);

        $counted = self::floor(ArbitragePrincipalEntry::principalBefore($user->id, $start));
        if (bccomp($counted, $total, 2) > 0) {
            $counted = $total;
        }

        $earned = '0.00';
        $reinvested = '0.00';
        foreach (StaffWalletEntry::query()
            ->where('user_id', $user->id)
            ->whereIn('type', [StaffWalletEntry::TYPE_PARTNER_PROFIT, StaffWalletEntry::TYPE_PRINCIPAL_REINVEST])
            ->get(['type', 'amount']) as $entry) {
            if ($entry->type === StaffWalletEntry::TYPE_PARTNER_PROFIT) {
                $earned = bcadd($earned, (string) $entry->amount, 2);
            } else {
                $reinvested = bcadd($reinvested, bcsub('0.00', (string) $entry->amount, 2), 2);
            }
        }

        $earnedNetCents = (int) bcmul(self::floor(bcsub($earned, $reinvested, 2)), '100', 0);
        $reinvestableCents = max(0, min($earnedNetCents, StaffWithdrawal::availableCents($user->id)));

        $pending = '0.00';
        foreach (ArbitrageDeposit::query()
            ->where('user_id', $user->id)
            ->where('status', ArbitrageDeposit::STATUS_PENDING)
            ->pluck('amount') as $amount) {
            $pending = bcadd($pending, (string) $amount, 2);
        }

        $profile = ArbitragePartner::query()->where('user_id', $user->id)->first();
        $termsOk = $profile
            && $profile->terms_accepted_at !== null
            && $profile->terms_version === (string) config('arbitrage.terms_version');

        return [
            'total' => $total,
            'counted' => $counted,
            'later' => bcsub($total, $counted, 2),
            'pending_deposits' => $pending,
            'earned' => $earned,
            'reinvested' => $reinvested,
            'reinvestable' => bcdiv((string) $reinvestableCents, '100', 2),
            'reinvest_minimum' => number_format((float) config('arbitrage.reinvest_minimum', 1000), 2, '.', ''),
            'profile_status' => $profile?->status,
            'terms_ok' => (bool) $termsOk,
            'can_reinvest' => $profile !== null && $profile->status === ArbitragePartner::STATUS_ACTIVE && $termsOk,
        ];
    }

    private static function floor(string $value): string
    {
        return bccomp($value, '0', 2) > 0 ? $value : '0.00';
    }
}
