<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Sales report — {{ $store->name }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
    h1 { font-size: 16px; margin: 0 0 2px; }
    h2 { font-size: 11px; margin: 16px 0 4px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; margin-top: 4px; }
    th { background: #f1f5f9; text-align: left; font-size: 9px; text-transform: uppercase; padding: 5px 4px; border-bottom: 1px solid #cbd5e1; }
    td { padding: 5px 4px; border-bottom: 1px solid #e2e8f0; }
    .r { text-align: right; }
    .total td { font-weight: bold; border-top: 2px solid #0f172a; }
</style>
</head>
<body>
@php($n = fn ($v) => number_format((float) $v, 2))
    <h1>Sales report</h1>
    <div class="muted">{{ $store->name }} &middot;
        {{ $report['period']['from'] === $report['period']['to'] ? $report['period']['from'] : $report['period']['from'].' to '.$report['period']['to'] }}
        &middot; Generated {{ $generatedAt }} (Lagos time)</div>

    <h2>Summary</h2>
    <table>
        <tr><td>Sales recorded ({{ $report['sales_count'] }})</td><td class="r">{{ $n($report['sales_total']) }}</td></tr>
        <tr><td>Less: value returned ({{ $report['returns']['count'] }})</td><td class="r">- {{ $n($report['returns']['value']) }}</td></tr>
        <tr class="total"><td>Net revenue</td><td class="r">{{ $n($report['net_revenue']) }}</td></tr>
        <tr><td>Payments collected (tips excluded)</td><td class="r">{{ $n($report['collected']) }}</td></tr>
    </table>

    <h2>Returns</h2>
    <table>
        <tr><td>Value returned</td><td class="r">{{ $n($report['returns']['value']) }}</td></tr>
        <tr><td>Refunded in cash</td><td class="r">{{ $n($report['returns']['refunded_cash']) }}</td></tr>
        <tr><td>Refunded by bank</td><td class="r">{{ $n($report['returns']['refunded_bank']) }}</td></tr>
        <tr><td>Applied to unpaid balances</td><td class="r">{{ $n($report['returns']['applied']) }}</td></tr>
        <tr><td>Still owed back to customers</td><td class="r">{{ $n($report['returns']['owed']) }}</td></tr>
    </table>

    <h2>Payments by method</h2>
    <table>
        @forelse ($report['methods'] as $method => $amount)
            <tr><td>{{ $method }}</td><td class="r">{{ $n($amount) }}</td></tr>
        @empty
            <tr><td class="muted">No payments in this period.</td></tr>
        @endforelse
    </table>

    <h2>Items sold (net of returns)</h2>
    <table>
        <thead><tr><th>Item</th><th>Unit</th><th class="r">Quantity</th><th class="r">Revenue</th></tr></thead>
        <tbody>
        @forelse ($report['items'] as $item)
            <tr><td>{{ $item['name'] }}</td><td>{{ $item['unit'] }}</td><td class="r">{{ rtrim(rtrim($item['quantity'], '0'), '.') ?: '0' }}</td><td class="r">{{ $n($item['revenue']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No sales in this period.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if (isset($report['profit']))
        <h2>Profit</h2>
        <table>
            <tr><td>Cost of goods sold (net of returns)</td><td class="r">{{ $n($report['profit']['cost']) }}</td></tr>
            <tr class="total"><td>Gross profit</td><td class="r">{{ $n($report['profit']['gross_profit']) }}</td></tr>
            <tr><td>Margin</td><td class="r">{{ $report['profit']['margin_percent'] !== null ? $report['profit']['margin_percent'].'%' : '—' }}</td></tr>
            @if ($report['profit']['uncosted_lines'] > 0)
                <tr><td class="muted" colspan="2">{{ $report['profit']['uncosted_lines'] }} line(s) have no recorded cost and are left out of profit.</td></tr>
            @endif
        </table>
    @endif
</body>
</html>
