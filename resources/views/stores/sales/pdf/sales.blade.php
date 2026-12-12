<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Sales report — {{ $store->name }}</title>
<style>
    @page { margin: 28px 30px; }

    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; line-height: 1.4; }
    table { width: 100%; border-collapse: collapse; }
    tr { page-break-inside: avoid; }
    .r { text-align: right; }
    .muted { color: #64748b; }
    .num { font-weight: bold; }

    /* Hero */
    .hero { width: 100%; background: #0f172a; border-radius: 8px; margin-top: 8px; }
    .hero td { padding: 16px 18px; vertical-align: bottom; }
    .hero .eyebrow { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2px; color: #a5b4fc; }
    .hero h1 { font-size: 20px; margin: 4px 0 3px; color: #ffffff; }
    .hero .meta { font-size: 9px; color: #cbd5e1; }

    /* Key figures */
    .kpis { width: 100%; margin-top: 12px; border-collapse: separate; border-spacing: 6px 0; margin-left: -6px; width: 103%; }
    .kpi { border: 1px solid #e2e8f0; border-radius: 6px; padding: 9px 10px; }
    .kpi .label { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; }
    .kpi .value { font-size: 15px; font-weight: bold; margin-top: 4px; }
    .kpi-emerald { background: #ecfdf5; border-color: #a7f3d0; }
    .kpi-emerald .label { color: #047857; } .kpi-emerald .value { color: #064e3b; }
    .kpi-indigo { background: #eef2ff; border-color: #c7d2fe; }
    .kpi-indigo .label { color: #4338ca; } .kpi-indigo .value { color: #1e1b4b; }
    .kpi-rose { background: #fff1f2; border-color: #fecdd3; }
    .kpi-rose .label { color: #be123c; } .kpi-rose .value { color: #881337; }

    /* Section headers */
    h2 { font-size: 11px; margin: 18px 0 6px; padding: 6px 9px; border-left: 4px solid #64748b; background: #f1f5f9; color: #0f172a; border-radius: 3px; }
    h2.indigo  { border-left-color: #4f46e5; background: #eef2ff; color: #312e81; }
    h2.rose    { border-left-color: #e11d48; background: #fff1f2; color: #881337; }
    h2.emerald { border-left-color: #10b981; background: #ecfdf5; color: #064e3b; }
    h2.sky     { border-left-color: #0ea5e9; background: #f0f9ff; color: #0c4a6e; }
    h2.violet  { border-left-color: #8b5cf6; background: #f5f3ff; color: #4c1d95; }

    /* Tables */
    .box { border: 1px solid #e2e8f0; border-radius: 6px; }
    .box td { padding: 6px 9px; border-bottom: 1px solid #e2e8f0; }
    .box tr:last-child td { border-bottom: 0; }
    th { background: #eef2ff; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; color: #475569; padding: 6px 9px; border-bottom: 1px solid #c7d2fe; }
    th.r { text-align: right; }
    .total td { font-weight: bold; background: #f8fafc; border-top: 2px solid #0f172a; font-size: 11px; }
    .total-emerald td { background: #ecfdf5; color: #064e3b; border-top-color: #10b981; }

    /* Empty and notice */
    .empty { border: 1px dashed #cbd5e1; background: #f8fafc; border-radius: 6px; padding: 12px; text-align: center; color: #64748b; }
    .notice { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
</style>
</head>
<body>
@include('pdf.partials.letterhead')
@php($n = fn ($v) => number_format((float) $v, 2))

    {{-- Hero --}}
    <table class="hero">
        <tr>
            <td>
                <div class="eyebrow">{{ $store->name }}</div>
                <h1>Sales report</h1>
                <div class="meta">{{ $store->name }} &middot;
                    {{ $report['period']['from'] === $report['period']['to'] ? $report['period']['from'] : $report['period']['from'].' to '.$report['period']['to'] }}
                    &middot; Generated {{ $generatedAt }} (Lagos time)</div>
            </td>
        </tr>
    </table>

    {{-- Key figures --}}
    <table class="kpis">
        <tr>
            <td class="kpi kpi-indigo">
                <div class="label">Net revenue</div>
                <div class="value">{{ $n($report['net_revenue']) }}</div>
            </td>
            <td class="kpi kpi-emerald">
                <div class="label">Payments collected</div>
                <div class="value">{{ $n($report['collected']) }}</div>
            </td>
            <td class="kpi kpi-rose">
                <div class="label">Value returned</div>
                <div class="value">{{ $n($report['returns']['value']) }}</div>
            </td>
        </tr>
    </table>

    {{-- Summary --}}
    <h2 class="indigo">Summary</h2>
    <table class="box">
        <tr><td>Sales recorded ({{ $report['sales_count'] }})</td><td class="r num">{{ $n($report['sales_total']) }}</td></tr>
        <tr><td>Less: value returned ({{ $report['returns']['count'] }})</td><td class="r num">- {{ $n($report['returns']['value']) }}</td></tr>
        <tr class="total"><td>Net revenue</td><td class="r">{{ $n($report['net_revenue']) }}</td></tr>
        <tr><td>Payments collected (tips excluded)</td><td class="r num">{{ $n($report['collected']) }}</td></tr>
    </table>

    {{-- Returns --}}
    <h2 class="rose">Returns</h2>
    <table class="box">
        <tr><td>Value returned</td><td class="r num">{{ $n($report['returns']['value']) }}</td></tr>
        <tr><td>Refunded in cash</td><td class="r num">{{ $n($report['returns']['refunded_cash']) }}</td></tr>
        <tr><td>Refunded by bank</td><td class="r num">{{ $n($report['returns']['refunded_bank']) }}</td></tr>
        <tr><td>Applied to unpaid balances</td><td class="r num">{{ $n($report['returns']['applied']) }}</td></tr>
        <tr><td>Still owed back to customers</td><td class="r num">{{ $n($report['returns']['owed']) }}</td></tr>
    </table>

    {{-- Payments by method --}}
    <h2 class="emerald">Payments by method</h2>
    <table class="box">
        @forelse ($report['methods'] as $method => $amount)
            <tr><td>{{ $method }}</td><td class="r num">{{ $n($amount) }}</td></tr>
        @empty
            <tr><td class="muted" style="text-align:center; padding: 12px;">No payments in this period.</td></tr>
        @endforelse
    </table>

    {{-- Items sold --}}
    <h2 class="sky">Items sold (net of returns)</h2>
    <table class="box">
        <thead><tr><th>Item</th><th>Unit</th><th class="r">Quantity</th><th class="r">Revenue</th></tr></thead>
        <tbody>
        @forelse ($report['items'] as $item)
            <tr><td>{{ $item['name'] }}</td><td>{{ $item['unit'] }}</td><td class="r">{{ rtrim(rtrim($item['quantity'], '0'), '.') ?: '0' }}</td><td class="r num">{{ $n($item['revenue']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted" style="text-align:center; padding: 12px;">No sales in this period.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{-- Profit --}}
    @if (isset($report['profit']))
        <h2 class="violet">Profit</h2>
        <table class="box">
            <tr><td>Cost of goods sold (net of returns)</td><td class="r num">{{ $n($report['profit']['cost']) }}</td></tr>
            <tr class="total total-emerald"><td>Gross profit</td><td class="r">{{ $n($report['profit']['gross_profit']) }}</td></tr>
            <tr><td>Margin</td><td class="r num">{{ $report['profit']['margin_percent'] !== null ? $report['profit']['margin_percent'].'%' : '—' }}</td></tr>
            @if ($report['profit']['uncosted_lines'] > 0)
                <tr class="notice"><td colspan="2">{{ $report['profit']['uncosted_lines'] }} line(s) have no recorded cost and are left out of profit.</td></tr>
            @endif
        </table>
    @endif
</body>
</html>