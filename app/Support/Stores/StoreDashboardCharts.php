<?php

namespace App\Support\Stores;

/**
 * Pure reshaping of already-computed dashboard arrays into Chart.js payloads.
 * Reads nothing from the database and changes no metric definition.
 * Every method returns null when there is nothing worth drawing.
 */
class StoreDashboardCharts
{
    private const MAX_SLICES = 6;

    private const MAX_ITEMS = 15;

    public static function remittance(?array $latest): ?array
    {
        if (! $latest || (float) $latest['closing_total'] <= 0) {
            return null;
        }

        $config = self::arc('doughnut', [
            'Confirmed by finance' => $latest['confirmed'],
            'Submitted, awaiting review' => $latest['pending'],
            'Still to submit' => $latest['still_to_submit'],
        ], ['#059669', '#0ea5e9', '#f59e0b']);

        if ($config) {
            $config['over_remitted'] = bccomp(
                bcadd($latest['confirmed'], $latest['pending'], 2),
                $latest['closing_total'],
                2
            ) > 0;
        }

        return $config;
    }

    public static function expensesByCategory(array $byCategory): ?array
    {
        return self::arc('pie', self::label($byCategory));
    }

    public static function expenseTypes(array $expenses): ?array
    {
        return self::arc('doughnut', [
            'Operating' => $expenses['operating'] ?? 0,
            'Goods purchases' => $expenses['goods_purchase'] ?? 0,
            'Debt repayments' => $expenses['debt_repayment'] ?? 0,
        ], ['#e11d48', '#f59e0b', '#64748b']);
    }

    public static function paymentMethods(array $byMethod): ?array
    {
        return self::arc('doughnut', self::label($byMethod));
    }

    public static function stockValueByCategory(array $byCategory): ?array
    {
        return self::arc('pie', $byCategory);
    }

    public static function receivablesAge(array $buckets): ?array
    {
        $labels = array_column($buckets, 'label');
        $values = array_map(fn ($b) => (float) $b['amount'], $buckets);

        if (array_sum($values) <= 0) {
            return null;
        }

        return self::bar($labels, [['label' => 'Outstanding', 'data' => $values, 'color' => '#f59e0b']]);
    }

    public static function marginByUnit(array $rows): ?array
    {
        if (! $rows) {
            return null;
        }

        return self::bar(
            array_map(fn ($r) => ucfirst($r['unit']), $rows),
            [
                ['label' => 'Revenue', 'data' => array_map(fn ($r) => (float) $r['revenue'], $rows), 'color' => '#4f46e5'],
                ['label' => 'Cost', 'data' => array_map(fn ($r) => (float) $r['cost'], $rows), 'color' => '#64748b'],
                ['label' => 'Margin', 'data' => array_map(fn ($r) => (float) $r['margin'], $rows), 'color' => '#059669'],
            ]
        );
    }

    public static function topItems(array $items): ?array
    {
        $items = array_slice($items, 0, self::MAX_ITEMS);

        if (! $items) {
            return null;
        }

        return self::bar(
            array_map(fn ($i) => $i['description'], $items),
            [['label' => 'Revenue', 'data' => array_map(fn ($i) => (float) $i['revenue'], $items), 'color' => '#4f46e5']],
            horizontal: true
        );
    }

    /** Counted close against confirmed and pending remittances, per day. */
    public static function remittedByDay(array $reconciliation): ?array
    {
        $rows = array_values(array_filter($reconciliation, fn ($r) => $r['counted_total'] !== null));

        if (! $rows) {
            return null;
        }

        return self::bar(
            array_map(fn ($r) => self::shortDate($r['business_date']), $rows),
            [
                ['label' => 'Counted close', 'data' => array_map(fn ($r) => (float) $r['counted_total'], $rows), 'color' => '#334155'],
                ['label' => 'Remitted (confirmed)', 'data' => array_map(fn ($r) => (float) $r['remitted_confirmed'], $rows), 'color' => '#059669'],
                ['label' => 'Remitted (pending)', 'data' => array_map(fn ($r) => (float) $r['remitted_pending'], $rows), 'color' => '#0ea5e9'],
            ]
        );
    }

    /** Expected against counted total, per closed day. */
    public static function expectedVsCounted(array $reconciliation): ?array
    {
        $rows = array_values(array_filter($reconciliation, fn ($r) => $r['counted_total'] !== null));

        if (! $rows) {
            return null;
        }

        return self::bar(
            array_map(fn ($r) => self::shortDate($r['business_date']), $rows),
            [
                ['label' => 'Expected', 'data' => array_map(fn ($r) => (float) $r['expected_total'], $rows), 'color' => '#6366f1'],
                ['label' => 'Counted', 'data' => array_map(fn ($r) => (float) $r['counted_total'], $rows), 'color' => '#059669'],
            ]
        );
    }

    /**
     * One chart per unit (units are never mixed). Top items by stock level,
     * the rest folded into "Others".
     *
     * @return array<string, array> keyed by unit
     */
    public static function stockComparison(array $items): array
    {
        return self::stockByUnit($items, fn (array $group) => [
            ['label' => 'Expected on hand', 'data' => array_map(fn ($i) => (float) $i['computed_available'], $group), 'color' => '#6366f1'],
            ['label' => 'Stock level', 'data' => array_map(fn ($i) => (float) $i['level_available'], $group), 'color' => '#0ea5e9'],
        ]);
    }

    /** @return array<string, array> keyed by unit */
    public static function stockMovements(array $items): array
    {
        return self::stockByUnit($items, fn (array $group) => [
            ['label' => 'Opening', 'data' => array_map(fn ($i) => (float) $i['opening'], $group), 'color' => '#64748b'],
            ['label' => 'Added', 'data' => array_map(fn ($i) => (float) $i['added'], $group), 'color' => '#059669'],
            ['label' => 'Received', 'data' => array_map(fn ($i) => (float) $i['received'], $group), 'color' => '#0ea5e9'],
            ['label' => 'Sold', 'data' => array_map(fn ($i) => (float) $i['sold'], $group), 'color' => '#e11d48'],
            ['label' => 'Sent out', 'data' => array_map(fn ($i) => (float) $i['sent_out'], $group), 'color' => '#f59e0b'],
        ], stacked: true);
    }

    // ---- helpers ----

    private static function stockByUnit(array $items, callable $datasets, bool $stacked = false): array
    {
        $out = [];

        foreach (collect($items)->groupBy('unit') as $unit => $rows) {
            $rows = $rows->sortByDesc(fn ($i) => (float) $i['level_available'])->values()->all();
            $top = array_slice($rows, 0, self::MAX_ITEMS);
            $rest = array_slice($rows, self::MAX_ITEMS);

            if ($rest) {
                $others = ['description' => 'Others ('.count($rest).')', 'unit' => $unit];
                foreach (['computed_available', 'level_available', 'opening', 'added', 'received', 'sold', 'sent_out'] as $key) {
                    $others[$key] = (string) array_sum(array_map(fn ($r) => (float) $r[$key], $rest));
                }
                $top[] = $others;
            }

            $labels = array_map(fn ($i) => $i['description'], $top);
            $sets = $datasets($top);
            $hasData = false;
            foreach ($sets as $set) {
                if (array_sum(array_map('abs', $set['data'])) > 0) {
                    $hasData = true;
                }
            }

            if ($hasData) {
                $out[(string) $unit] = self::bar($labels, $sets, stacked: $stacked, format: 'quantity');
            }
        }

        ksort($out);

        return $out;
    }

    private static function label(array $map): array
    {
        $out = [];
        foreach ($map as $key => $value) {
            $out[ucfirst(str_replace('_', ' ', (string) $key))] = $value;
        }

        return $out;
    }

    /** Pie or doughnut; slices beyond MAX_SLICES fold into "Other". Fixed colours follow their slice. */
    private static function arc(string $type, array $map, ?array $colors = null): ?array
    {
        $paired = [];
        $i = 0;
        foreach ($map as $name => $value) {
            if ((float) $value > 0) {
                $paired[$name] = ['value' => (float) $value, 'color' => $colors[$i] ?? null];
            }
            $i++;
        }

        if (! $paired) {
            return null;
        }

        if (! $colors) {
            uasort($paired, fn ($a, $b) => $b['value'] <=> $a['value']);
            if (count($paired) > self::MAX_SLICES) {
                $keep = array_slice($paired, 0, self::MAX_SLICES - 1, true);
                $keep['Other'] = [
                    'value' => array_sum(array_column(array_slice($paired, self::MAX_SLICES - 1, null, true), 'value')),
                    'color' => null,
                ];
                $paired = $keep;
            }
        }

        $dataset = ['label' => 'Amount', 'data' => array_column($paired, 'value')];
        if ($colors) {
            $dataset['colors'] = array_column($paired, 'color');
        }

        return [
            'type' => $type,
            'format' => 'currency',
            'labels' => array_keys($paired),
            'datasets' => [$dataset],
        ];
    }

    private static function bar(array $labels, array $datasets, bool $horizontal = false, bool $stacked = false, string $format = 'currency'): array
    {
        return [
            'type' => 'bar',
            'horizontal' => $horizontal,
            'stacked' => $stacked,
            'format' => $format,
            'labels' => array_values($labels),
            'datasets' => $datasets,
        ];
    }

    private static function shortDate(string $date): string
    {
        return \Carbon\Carbon::parse($date)->format('d M');
    }
}
