<?php

namespace App\Support\Pdf;

/** Builds the dashboard PDF charts (SVG data URIs) from StoreDashboardMetrics::performance(). */
class DashboardPdfCharts
{
    public static function build(array $p, bool $withProfit): array
    {
        $f = fn (array $a) => array_map('floatval', $a);
        $lab = fn (array $a) => collect($a)->mapWithKeys(fn ($v, $k) => [ucfirst(str_replace('_', ' ', (string) $k)) => (float) $v])->all();

        $charts = [
            'Daily revenue (blue) and collections (green)' => SvgChart::daily($f($p['revenue_by_day'] ?? []), $f($p['collections_by_day'] ?? [])),
            'Payments collected by method' => SvgChart::horizontal($lab($p['collections_by_method'] ?? []), '#059669'),
            'Unpaid sales by age' => SvgChart::horizontal(collect($p['receivables']['buckets'] ?? [])->mapWithKeys(fn ($b) => [($b['label'] ?? '') => (float) ($b['amount'] ?? 0)])->all(), '#d97706'),
            'Expenses by category' => SvgChart::horizontal($lab($p['expenses']['by_category'] ?? []), '#e11d48'),
            'Top items by revenue' => SvgChart::horizontal(collect($p['top_items'] ?? [])->mapWithKeys(fn ($i) => [($i['description'] ?? '') => (float) ($i['revenue'] ?? 0)])->all(), '#4f46e5'),
        ];

        if ($withProfit) {
            $charts['Margin by unit'] = SvgChart::horizontal(collect($p['units_by_type'] ?? [])->mapWithKeys(fn ($u) => [($u['unit'] ?? '') => (float) ($u['margin'] ?? 0)])->all(), '#7c3aed');
        }

        return array_map(fn ($svg) => $svg ? SvgChart::dataUri($svg) : null, $charts);
    }
}
