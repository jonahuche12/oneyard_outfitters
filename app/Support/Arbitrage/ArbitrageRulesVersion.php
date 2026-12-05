<?php

namespace App\Support\Arbitrage;

/**
 * Which pool rules apply to a cycle. The revised rules start with the first cycle
 * whose last business date is on or after arbitrage.rules.effective_date. While
 * that date is unset, every cycle uses the original rule.
 */
class ArbitrageRulesVersion
{
    public const CURRENT = 'v2';

    public static function effectiveDate(): ?string
    {
        $date = config('arbitrage.rules.effective_date');

        return $date ? substr((string) $date, 0, 10) : null;
    }

    public static function appliesTo(string $cycleEnd): bool
    {
        $effective = self::effectiveDate();

        return $effective !== null && substr($cycleEnd, 0, 10) >= $effective;
    }
}
