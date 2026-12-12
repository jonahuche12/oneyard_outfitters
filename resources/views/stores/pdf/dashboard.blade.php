<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Dashboard report — {{ $store->name }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    tr { page-break-inside: avoid; }
    .muted { color: #64748b; }
    .r { text-align: right; }
    .nowrap { white-space: nowrap; }

    /* Report header band */
    .hero { background: #0f172a; color: #ffffff; padding: 14px 16px; border-radius: 8px; margin-top: 8px; }
    .hero td { vertical-align: top; }
    .hero-eyebrow { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #a5b4fc; font-weight: bold; }
    .hero-title { font-size: 18px; font-weight: bold; margin: 3px 0 2px; color: #ffffff; }
    .hero-store { font-size: 11px; color: #e2e8f0; font-weight: bold; }
    .hero-meta { font-size: 9px; color: #94a3b8; margin-top: 3px; }
    .hero-pill { display: inline-block; background: #312e81; color: #c7d2fe; font-size: 8px; font-weight: bold; padding: 3px 8px; border-radius: 10px; }

    /* Summary tiles */
    .tiles { border-collapse: separate; border-spacing: 6px 0; margin: 10px -6px 0; width: 102%; }
    .tile { border-radius: 6px; padding: 8px 10px; width: 25%; }
    .tile-label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: bold; }
    .tile-value { font-size: 14px; font-weight: bold; margin-top: 3px; }
    .tile-indigo  { background: #eef2ff; border: 1px solid #c7d2fe; }
    .tile-indigo  .tile-label { color: #4338ca; } .tile-indigo  .tile-value { color: #1e1b4b; }
    .tile-emerald { background: #ecfdf5; border: 1px solid #a7f3d0; }
    .tile-emerald .tile-label { color: #047857; } .tile-emerald .tile-value { color: #022c22; }
    .tile-blue    { background: #eff6ff; border: 1px solid #bfdbfe; }
    .tile-blue    .tile-label { color: #1d4ed8; } .tile-blue    .tile-value { color: #172554; }
    .tile-violet  { background: #f5f3ff; border: 1px solid #ddd6fe; }
    .tile-violet  .tile-label { color: #6d28d9; } .tile-violet  .tile-value { color: #2e1065; }

    /* Section headings */
    h2 { font-size: 11px; font-weight: bold; margin: 16px 0 5px; padding: 6px 10px; border-radius: 4px; border-left: 4px solid #64748b; background: #f1f5f9; color: #0f172a; }
    h2.sec-indigo  { border-left-color: #4f46e5; background: #eef2ff; color: #3730a3; }
    h2.sec-emerald { border-left-color: #059669; background: #ecfdf5; color: #065f46; }
    h2.sec-blue    { border-left-color: #2563eb; background: #eff6ff; color: #1e40af; }
    h2.sec-violet  { border-left-color: #7c3aed; background: #f5f3ff; color: #5b21b6; }
    h2.sec-rose    { border-left-color: #e11d48; background: #fff1f2; color: #9f1239; }
    h2.sec-amber   { border-left-color: #d97706; background: #fffbeb; color: #92400e; }
    h2.sec-sky     { border-left-color: #0284c7; background: #f0f9ff; color: #075985; }

    /* Data tables */
    .data { border: 1px solid #e2e8f0; }
    .data th { background: #f8fafc; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; padding: 6px 8px; border-bottom: 1px solid #cbd5e1; }
    .data th.r { text-align: right; }
    .data td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    .data tr.alt td { background: #f8fafc; }
    .data td.val { text-align: right; font-weight: bold; white-space: nowrap; color: #0f172a; }
    .data tr.sub td { background: #ffffff; color: #64748b; font-size: 9px; padding-top: 4px; padding-bottom: 4px; }
    .data tr.sub td.val { font-weight: normal; color: #64748b; }
    .data tr.total td { background: #ecfdf5; border-top: 2px solid #059669; font-weight: bold; color: #064e3b; font-size: 11px; }
    .data tr.empty td { text-align: center; color: #64748b; padding: 14px 8px; background: #f8fafc; border: 1px dashed #cbd5e1; }
    .note { margin-top: 6px; padding: 6px 10px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 4px; color: #92400e; font-size: 9px; }
</style>
</head>
<body>
@include('pdf.partials.letterhead')
@php
    $n = fn ($v) => number_format((float) $v, 2);
    $p = $performance;
    $exp = $p['expenses'] ?? [];
    $rec = $p['receivables'] ?? [];
@endphp

    {{-- Report header --}}
    <table class="hero">
        <tr>
            <td>
                <div class="hero-eyebrow">Store performance</div>
                <div class="hero-title">Dashboard report</div>
                <div class="hero-store">{{ $store->name }}</div>
                <div class="hero-meta">{{ $from === $to ? $from : $from.' to '.$to }} &middot; Generated {{ $generatedAt }} (Lagos time)</div>
            </td>
        </tr>
    </table>

    {{-- Key figures --}}
    <table class="tiles">
        <tr>
            <td class="tile tile-indigo">
                <div class="tile-label">Net revenue</div>
                <div class="tile-value">&#8358;{{ $n($p['revenue'] ?? 0) }}</div>
            </td>
            <td class="tile tile-emerald">
                <div class="tile-label">Payments collected</div>
                <div class="tile-value">&#8358;{{ $n($p['collections'] ?? 0) }}</div>
            </td>
            <td class="tile tile-blue">
                <div class="tile-label">Sales recorded</div>
                <div class="tile-value">{{ $p['transactions'] ?? 0 }}</div>
            </td>
            <td class="tile tile-violet">
                <div class="tile-label">Average sale</div>
                <div class="tile-value">&#8358;{{ $n($p['average_sale'] ?? 0) }}</div>
            </td>
        </tr>
    </table>

    <h2 class="sec-indigo">Sales</h2>
    <table class="data">
        <tr><td>Net revenue (after returns)</td><td class="val">&#8358;{{ $n($p['revenue'] ?? 0) }}</td></tr>
        <tr class="alt"><td>Value returned</td><td class="val">&#8358;{{ $n($p['returns_value'] ?? 0) }}</td></tr>
        <tr><td>Sales recorded</td><td class="val">{{ $p['transactions'] ?? 0 }}</td></tr>
        <tr class="alt"><td>Average sale</td><td class="val">&#8358;{{ $n($p['average_sale'] ?? 0) }}</td></tr>
        <tr><td>Payments collected (tips excluded)</td><td class="val">&#8358;{{ $n($p['collections'] ?? 0) }}</td></tr>
        <tr class="alt"><td>Tips</td><td class="val">&#8358;{{ $n($p['tips'] ?? 0) }}</td></tr>
    </table>

    <h2 class="sec-emerald">Collections by method</h2>
    <table class="data">
        @forelse (($p['collections_by_method'] ?? []) as $method => $amount)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ ucfirst((string) $method) }}</td><td class="val">&#8358;{{ $n($amount) }}</td></tr>
        @empty
            <tr class="empty"><td>No payments in this period.</td></tr>
        @endforelse
    </table>

    <h2 class="sec-blue">Units sold (net of returns)</h2>
    <table class="data">
        <thead><tr><th>Unit</th><th class="r">Quantity</th><th class="r">Revenue</th>@if ($canViewProfit)<th class="r">Margin</th>@endif</tr></thead>
        <tbody>
        @forelse (($p['units_by_type'] ?? []) as $u)
            <tr class="{{ $loop->even ? 'alt' : '' }}">
                <td>{{ $u['unit'] ?? '—' }}</td>
                <td class="val">{{ rtrim(rtrim((string) ($u['quantity'] ?? '0'), '0'), '.') ?: '0' }}</td>
                <td class="val">&#8358;{{ $n($u['revenue'] ?? 0) }}</td>
                @if ($canViewProfit)<td class="val">&#8358;{{ $n($u['margin'] ?? 0) }}</td>@endif
            </tr>
        @empty
            <tr class="empty"><td colspan="{{ $canViewProfit ? 4 : 3 }}">No sales in this period.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($canViewProfit)
        <h2 class="sec-emerald">Profit</h2>
        <table class="data">
            <tr><td>Cost of goods sold (net of returns)</td><td class="val">&#8358;{{ $n($p['cost_of_goods_sold'] ?? 0) }}</td></tr>
            <tr class="total"><td>Gross margin</td><td class="val">&#8358;{{ $n($p['gross_margin'] ?? 0) }}</td></tr>
            <tr><td>Margin</td><td class="val">{{ ($p['margin_percent'] ?? null) !== null ? $p['margin_percent'].'%' : '—' }}</td></tr>
        </table>
        @if (($p['uncosted_lines'] ?? 0) > 0)
            <div class="note">{{ $p['uncosted_lines'] }} line(s) have no recorded cost and are left out.</div>
        @endif
    @endif

    <h2 class="sec-violet">Top items by revenue</h2>
    <table class="data">
        <thead><tr><th>Item</th><th>Unit</th><th class="r">Quantity</th><th class="r">Revenue</th></tr></thead>
        <tbody>
        @forelse (($p['top_items'] ?? []) as $i)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $i['description'] ?? '—' }}</td><td>{{ $i['unit'] ?? '' }}</td><td class="val">{{ rtrim(rtrim((string) ($i['quantity'] ?? '0'), '0'), '.') ?: '0' }}</td><td class="val">&#8358;{{ $n($i['revenue'] ?? 0) }}</td></tr>
        @empty
            <tr class="empty"><td colspan="4">No sales in this period.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2 class="sec-rose">Unpaid sales</h2>
    <table class="data">
        @forelse (($rec['buckets'] ?? []) as $b)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $b['label'] ?? '' }} ({{ $b['count'] ?? 0 }})</td><td class="val">&#8358;{{ $n($b['amount'] ?? 0) }}</td></tr>
        @empty
            <tr class="empty"><td>No unpaid sales.</td></tr>
        @endforelse
    </table>

    <h2 class="sec-amber">Expenses</h2>
    <table class="data">
        <tr class="total" style="background:#fffbeb;"><td style="background:#fffbeb;border-top:2px solid #d97706;color:#78350f;">Total spent</td><td class="val" style="background:#fffbeb;border-top:2px solid #d97706;color:#78350f;">&#8358;{{ $n($exp['total'] ?? 0) }}</td></tr>
        <tr><td>Running costs</td><td class="val">&#8358;{{ $n($exp['operating'] ?? 0) }}</td></tr>
        <tr class="alt"><td>Goods purchases</td><td class="val">&#8358;{{ $n($exp['goods_purchase'] ?? 0) }}</td></tr>
        <tr><td>Debt repayments</td><td class="val">&#8358;{{ $n($exp['debt_repayment'] ?? 0) }}</td></tr>
        @foreach (($exp['by_category'] ?? []) as $category => $amount)
            <tr class="sub"><td>&nbsp;&nbsp;&nbsp;{{ ucfirst(str_replace('_', ' ', (string) $category)) }}</td><td class="val">&#8358;{{ $n($amount) }}</td></tr>
        @endforeach
    </table>

        @php($charts = $charts ?? [])
    @if (count(array_filter($charts)) > 0)
        <h2>Charts</h2>
        @foreach ($charts as $title => $uri)
            @if ($uri)
                <div style="page-break-inside: avoid; margin-bottom: 8px">
                    <div class="muted">{{ $title }}</div>
                    <img src="{{ $uri }}" style="width: 100%">
                </div>
            @endif
        @endforeach
    @endif

@isset($inventory)
        <h2 class="sec-sky">Stock position (now)</h2>
        <table class="data">
            <tr><td>Inventory value at cost</td><td class="val">&#8358;{{ $n($inventory['value'] ?? 0) }}</td></tr>
            <tr class="alt"><td>Quarantined value</td><td class="val">&#8358;{{ $n($inventory['quarantine_value'] ?? 0) }}</td></tr>
            <tr><td>Items held / out of stock</td><td class="val">{{ $inventory['items'] ?? 0 }} / {{ $inventory['out_of_stock'] ?? 0 }}</td></tr>
            @foreach (($inventory['by_unit'] ?? []) as $unit => $q)
                <tr class="sub"><td>&nbsp;&nbsp;&nbsp;{{ $unit }} available / quarantined</td><td class="val">{{ rtrim(rtrim((string) ($q['available'] ?? '0'), '0'), '.') ?: '0' }} / {{ rtrim(rtrim((string) ($q['quarantined'] ?? '0'), '0'), '.') ?: '0' }}</td></tr>
            @endforeach
        </table>
    @endisset
</body>
</html>