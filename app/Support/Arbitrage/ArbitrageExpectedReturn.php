<?php

namespace App\Support\Arbitrage;

use App\Models\ArbitragePoolShare;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;

/**
 * Read-only: one partner's own capital in the current cycle and an estimate of
 * the return, from that partner's own credits over the last 365 days. An
 * estimate from history, never a promise. Company figures are not used.
 */
class ArbitrageExpectedReturn
{
    public static function forUser(User $user, string $counted): array
    {
        $cutoff = Carbon::parse(StoreBusinessDay::today())->subDays(365)->toDateString();

        $credited = '0.00';
        $weighted = '0.00';
        $days = 0;
        $cycles = 0;

        $shares = ArbitragePoolShare::query()->where('user_id', $user->id)->with('pool.cycle')->get();

        foreach ($shares as $share) {
            $pool = $share->pool;
            $cycle = $pool?->cycle;

            if (! $cycle || $cycle->end_date->toDateString() < $cutoff || bccomp((string) $share->principal, '0', 2) <= 0) {
                continue;
            }

            $elapsed = (int) ($pool->elapsed_days ?: ($pool->snapshot['calculation']['elapsed_days'] ?? 0));
            if ($elapsed === 0) {
                $elapsed = max(1, $cycle->start_date->diffInDays($cycle->end_date) + 1);
            }

            $credited = bcadd($credited, (string) $share->amount, 2);
            $weighted = bcadd($weighted, bcmul((string) $share->principal, (string) $elapsed, 2), 2);
            $days += $elapsed;
            $cycles++;
        }

        $cap = null;
        $effective = config('arbitrage.rules.effective_date');
        if ($effective && StoreBusinessDay::today() >= substr((string) $effective, 0, 10)) {
            $cap = number_format((float) config('arbitrage.rules.annual_cap', 0.15) * 100, 2, '.', '');
        }

        return self::estimate($credited, $weighted, $days, $cycles, $counted, $cap);
    }

    /** Pure arithmetic, kept separate so it can be tested without fixtures. */
    public static function estimate(string $credited, string $weighted, int $days, int $cycles, string $counted, ?string $capPercent = null): array
    {
        $base = [
            'available' => false,
            'counted' => $counted,
            'cycles' => $cycles,
            'cycle_percent' => null,
            'cycle_amount' => null,
            'annual_percent' => null,
            'capped' => false,
        ];

        if ($cycles === 0 || $days === 0 || bccomp($weighted, '0', 2) <= 0) {
            return $base;
        }

        $perDay = bcdiv($credited, $weighted, 12);
        $avgDays = bcdiv((string) $days, (string) $cycles, 6);
        $annual = bcmul($perDay, '36500', 8);
        $cyclePct = bcmul(bcmul($perDay, $avgDays, 12), '100', 8);
        $capped = false;

        if ($capPercent !== null && bccomp($annual, $capPercent, 8) > 0) {
            $factor = bcdiv($capPercent, $annual, 10);
            $annual = $capPercent;
            $cyclePct = bcmul($cyclePct, $factor, 8);
            $capped = true;
        }

        $amount = bccomp($counted, '0', 2) > 0
            ? StoreNetProfit::round(bcmul($counted, bcdiv($cyclePct, '100', 12), 8), 2)
            : '0.00';

        return array_merge($base, [
            'available' => true,
            'cycle_percent' => StoreNetProfit::round($cyclePct, 2),
            'cycle_amount' => $amount,
            'annual_percent' => StoreNetProfit::round($annual, 2),
            'capped' => $capped,
        ]);
    }
}
