<?php

namespace App\Support\Arbitrage;

/**
 * The arbitrage pool arithmetic under the revised rules. Pure: no database.
 *
 *   base    = max(0, net profit - overdue unpaid debts)
 *   raw     = rate x base
 *   cap     = total principal x annual cap x elapsed days / 365
 *   pool    = min(raw, cap)          (the excess stays with the company)
 *
 * Unsold stock never enters profit; it only matters for the cover check.
 */
class ArbitragePoolRules
{
    public const DAYS_IN_YEAR = 365;

    public static function rate(): string
    {
        return number_format((float) config('arbitrage.rules.rate', 0.15), 4, '.', '');
    }

    public static function annualCap(): string
    {
        return number_format((float) config('arbitrage.rules.annual_cap', 0.15), 4, '.', '');
    }

    /**
     * Calendar days the cycle stands for: from the day after the previous cycle
     * ended to this cycle's last day, or the cycle's own span for the first one.
     */
    public static function elapsedDays(?string $previousEnd, string $start, string $end): int
    {
        $endTs = self::timestamp($end);

        if ($previousEnd === null) {
            return max(1, intdiv($endTs - self::timestamp($start), 86400) + 1);
        }

        return max(1, intdiv($endTs - self::timestamp($previousEnd), 86400));
    }

    public static function calculate(
        string $netProfit,
        string $overdueDebts,
        string $totalPrincipal,
        int $elapsedDays,
        ?string $rate = null,
        ?string $annualCap = null,
    ): array {
        $rate ??= self::rate();
        $annualCap ??= self::annualCap();
        $elapsedDays = max(1, $elapsedDays);

        $netProfit = bcadd($netProfit, '0', 2);
        $overdue = bccomp($overdueDebts, '0', 2) > 0 ? bcadd($overdueDebts, '0', 2) : '0.00';
        $principal = bccomp($totalPrincipal, '0', 2) > 0 ? bcadd($totalPrincipal, '0', 2) : '0.00';

        $after = bcsub($netProfit, $overdue, 2);
        $base = bccomp($after, '0', 2) > 0 ? $after : '0.00';

        $raw = StoreNetProfit::round(bcmul($base, $rate, 6), 2);

        $cap = StoreNetProfit::round(
            bcdiv(
                bcmul(bcmul($principal, $annualCap, 6), (string) $elapsedDays, 6),
                (string) self::DAYS_IN_YEAR,
                6
            ),
            2
        );

        $pool = bccomp($raw, $cap, 2) <= 0 ? $raw : $cap;
        $excess = bcsub($raw, $pool, 2);

        $binding = match (true) {
            bccomp($netProfit, '0', 2) <= 0 => 'no_profit',
            bccomp($base, '0', 2) <= 0 => 'debts',
            bccomp($raw, $cap, 2) > 0 => 'cap',
            default => 'rate',
        };

        $annualised = bccomp($principal, '0', 2) > 0
            ? StoreNetProfit::round(
                bcdiv(
                    bcmul($pool, '36500', 6),
                    bcmul($principal, (string) $elapsedDays, 6),
                    6
                ),
                2
            )
            : null;

        return [
            'rate' => $rate,
            'annual_cap' => $annualCap,
            'elapsed_days' => $elapsedDays,
            'net_profit' => $netProfit,
            'overdue_debts' => $overdue,
            'base' => $base,
            'raw_pool' => $raw,
            'return_cap' => $cap,
            'pool' => $pool,
            'excess' => $excess,
            'binding' => $binding,
            'annualised_return_percent' => $annualised,
        ];
    }

    /** Yearly net profit needed for the pool to deliver $targetPercent a year on $principal at this rate. */
    public static function profitNeededForTarget(string $principal, string $targetPercent, ?string $rate = null): string
    {
        $rate ??= self::rate();

        if (bccomp($rate, '0', 4) <= 0) {
            return '0.00';
        }

        return bcdiv(bcdiv(bcmul($principal, $targetPercent, 6), '100', 6), $rate, 2);
    }

    private static function timestamp(string $date): int
    {
        return (int) strtotime(substr($date, 0, 10).' 00:00:00 UTC');
    }
}
