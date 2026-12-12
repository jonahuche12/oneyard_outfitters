<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Dashboard report — {{ $store->name }}</title>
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
@php
    $n = fn ($v) => number_format((float) $v, 2);
    $p = $performance;
    $exp = $p['expenses'] ?? [];
    $rec = $p['receivables'] ?? [];
@endphp
    <h1>Dashboard report</h1>
    <div class="muted">{{ $store->name }} &middot; {{ $from === $to ? $from : $from.' to '.$to }} &middot; Generated {{ $generatedAt }} (Lagos time)</div>

    <h2>Sales</h2>
    <table>
        <tr><td>Net revenue (after returns)</td><td class="r">{{ $n($p['revenue'] ?? 0) }}</td></tr>
        <tr><td>Value returned</td><td class="r">{{ $n($p['returns_value'] ?? 0) }}</td></tr>
        <tr><td>Sales recorded</td><td class="r">{{ $p['transactions'] ?? 0 }}</td></tr>
        <tr><td>Average sale</td><td class="r">{{ $n($p['average_sale'] ?? 0) }}</td></tr>
        <tr><td>Payments collected (tips excluded)</td><td class="r">{{ $n($p['collections'] ?? 0) }}</td></tr>
        <tr><td>Tips</td><td class="r">{{ $n($p['tips'] ?? 0) }}</td></tr>
    </table>

    <h2>Collections by method</h2>
    <table>
        @forelse (($p['collections_by_method'] ?? []) as $method => $amount)
            <tr><td>{{ ucfirst((string) $method) }}</td><td class="r">{{ $n($amount) }}</td></tr>
        @empty
            <tr><td class="muted">No payments in this period.</td></tr>
        @endforelse
    </table>

    <h2>Units sold (net of returns)</h2>
    <table>
        <thead><tr><th>Unit</th><th class="r">Quantity</th><th class="r">Revenue</th>@if ($canViewProfit)<th class="r">Margin</th>@endif</tr></thead>
        <tbody>
        @forelse (($p['units_by_type'] ?? []) as $u)
            <tr>
                <td>{{ $u['unit'] ?? '—' }}</td>
                <td class="r">{{ rtrim(rtrim((string) ($u['quantity'] ?? '0'), '0'), '.') ?: '0' }}</td>
                <td class="r">{{ $n($u['revenue'] ?? 0) }}</td>
                @if ($canViewProfit)<td class="r">{{ $n($u['margin'] ?? 0) }}</td>@endif
            </tr>
        @empty
            <tr><td colspan="4" class="muted">No sales in this period.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($canViewProfit)
        <h2>Profit</h2>
        <table>
            <tr><td>Cost of goods sold (net of returns)</td><td class="r">{{ $n($p['cost_of_goods_sold'] ?? 0) }}</td></tr>
            <tr class="total"><td>Gross margin</td><td class="r">{{ $n($p['gross_margin'] ?? 0) }}</td></tr>
            <tr><td>Margin</td><td class="r">{{ ($p['margin_percent'] ?? null) !== null ? $p['margin_percent'].'%' : '—' }}</td></tr>
            @if (($p['uncosted_lines'] ?? 0) > 0)
                <tr><td class="muted" colspan="2">{{ $p['uncosted_lines'] }} line(s) have no recorded cost and are left out.</td></tr>
            @endif
        </table>
    @endif

    <h2>Top items by revenue</h2>
    <table>
        <thead><tr><th>Item</th><th>Unit</th><th class="r">Quantity</th><th class="r">Revenue</th></tr></thead>
        <tbody>
        @forelse (($p['top_items'] ?? []) as $i)
            <tr><td>{{ $i['description'] ?? '—' }}</td><td>{{ $i['unit'] ?? '' }}</td><td class="r">{{ rtrim(rtrim((string) ($i['quantity'] ?? '0'), '0'), '.') ?: '0' }}</td><td class="r">{{ $n($i['revenue'] ?? 0) }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No sales in this period.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Unpaid sales</h2>
    <table>
        @forelse (($rec['buckets'] ?? []) as $b)
            <tr><td>{{ $b['label'] ?? '' }} ({{ $b['count'] ?? 0 }})</td><td class="r">{{ $n($b['amount'] ?? 0) }}</td></tr>
        @empty
            <tr><td class="muted">No unpaid sales.</td></tr>
        @endforelse
    </table>

    <h2>Expenses</h2>
    <table>
        <tr><td>Total spent</td><td class="r">{{ $n($exp['total'] ?? 0) }}</td></tr>
        <tr><td>Running costs</td><td class="r">{{ $n($exp['operating'] ?? 0) }}</td></tr>
        <tr><td>Goods purchases</td><td class="r">{{ $n($exp['goods_purchase'] ?? 0) }}</td></tr>
        <tr><td>Debt repayments</td><td class="r">{{ $n($exp['debt_repayment'] ?? 0) }}</td></tr>
        @foreach (($exp['by_category'] ?? []) as $category => $amount)
            <tr><td class="muted">&nbsp;&nbsp;{{ ucfirst(str_replace('_', ' ', (string) $category)) }}</td><td class="r muted">{{ $n($amount) }}</td></tr>
        @endforeach
    </table>
    @isset($inventory)
        <h2>Stock position (now)</h2>
        <table>
            <tr><td>Inventory value at cost</td><td class="r">{{ $n($inventory['value'] ?? 0) }}</td></tr>
            <tr><td>Quarantined value</td><td class="r">{{ $n($inventory['quarantine_value'] ?? 0) }}</td></tr>
            <tr><td>Items held / out of stock</td><td class="r">{{ $inventory['items'] ?? 0 }} / {{ $inventory['out_of_stock'] ?? 0 }}</td></tr>
            @foreach (($inventory['by_unit'] ?? []) as $unit => $q)
                <tr><td class="muted">&nbsp;&nbsp;{{ $unit }} available / quarantined</td><td class="r muted">{{ rtrim(rtrim((string) ($q['available'] ?? '0'), '0'), '.') ?: '0' }} / {{ rtrim(rtrim((string) ($q['quarantined'] ?? '0'), '0'), '.') ?: '0' }}</td></tr>
            @endforeach
        </table>
    @endisset
</body>
</html>
