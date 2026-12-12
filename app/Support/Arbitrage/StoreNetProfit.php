<?php

namespace App\Support\Arbitrage;

use App\Models\Store;
use App\Support\Stores\StoreDashboardMetrics;

/**
 * Net profit of one store over a date range, using the same definition as the
 * store pool: gross margin x collected share (collections / revenue, at most 1)
 * minus operating expenses. Goods purchases and reserve spends are not expenses
 * here. A loss is a negative number.
 */
class StoreNetProfit
{
    public static function forRange(Store $store, string $from, string $to): array
    {
        return self::fromPerformance((new StoreDashboardMetrics($store, $from, $to))->performance());
    }

    /** Pure calculation from a StoreDashboardMetrics::performance() result. */
    public static function fromPerformance(array $performance): array
    {
        $revenue = (string) $performance['revenue'];
        $collections = (string) $performance['collections'];
        $operating = (string) $performance['expenses']['operating'];

        $ratio = bccomp($revenue, '0', 2) > 0
            ? self::min('1', bcdiv($collections, $revenue, 6))
            : '0';

        $collectedMargin = self::round(bcmul((string) $performance['gross_margin'], $ratio, 6), 2);

        return [
            'revenue' => $revenue,
            'collections' => $collections,
            'collection_ratio' => self::round($ratio, 4),
            'gross_margin' => (string) $performance['gross_margin'],
            'collected_margin' => $collectedMargin,
            'operating_expenses' => $operating,
            'net_profit' => bcsub($collectedMargin, $operating, 2),
            'expenses' => [
                'total' => (string) ($performance['expenses']['total'] ?? $operating),
                'operating' => $operating,
                'goods_purchase' => (string) ($performance['expenses']['goods_purchase'] ?? '0.00'),
                'debt_repayment' => (string) ($performance['expenses']['debt_repayment'] ?? '0.00'),
                'by_category' => $performance['expenses']['by_category'] ?? [],
            ],
            'uncosted_lines' => (int) ($performance['uncosted_lines'] ?? 0),
        ];
    }

    public static function round(string $value, int $scale): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';

        return bccomp($value, '0', 8) < 0
            ? bcsub($value, $half, $scale)
            : bcadd($value, $half, $scale);
    }

    private static function min(string $a, string $b): string
    {
        return bccomp($a, $b, 6) <= 0 ? $a : $b;
    }
}
