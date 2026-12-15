<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt {{ $r['sale_number'] }} — {{ $store->name }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    tr { page-break-inside: avoid; }
    .r { text-align: right; }

    .hero { background: #0f172a; color: #ffffff; padding: 14px 16px; border-radius: 8px; margin-top: 8px; }
    .hero td { vertical-align: top; }
    .hero-eyebrow { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #a5b4fc; font-weight: bold; }
    .hero-title { font-size: 18px; font-weight: bold; margin: 3px 0 2px; color: #ffffff; }
    .hero-store { font-size: 11px; color: #e2e8f0; font-weight: bold; }
    .hero-meta { font-size: 9px; color: #94a3b8; margin-top: 3px; }

    h2 { font-size: 11px; font-weight: bold; margin: 16px 0 5px; padding: 6px 10px; border-radius: 4px; border-left: 4px solid #64748b; background: #f1f5f9; color: #0f172a; }
    h2.sec-indigo  { border-left-color: #4f46e5; background: #eef2ff; color: #3730a3; }
    h2.sec-violet  { border-left-color: #7c3aed; background: #f5f3ff; color: #5b21b6; }
    h2.sec-emerald { border-left-color: #059669; background: #ecfdf5; color: #065f46; }
    h2.sec-rose    { border-left-color: #e11d48; background: #fff1f2; color: #9f1239; }
    h2.sec-amber   { border-left-color: #d97706; background: #fffbeb; color: #92400e; }

    .cust td { background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 8px 10px; }
    .cust .k { font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: bold; color: #4338ca; }
    .cust .v { font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 3px; }

    .data { border: 1px solid #e2e8f0; }
    .data th { background: #f8fafc; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; padding: 6px 8px; border-bottom: 1px solid #cbd5e1; }
    .data th.r { text-align: right; }
    .data td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    .data tr.alt td { background: #f8fafc; }
    .data td.val { text-align: right; font-weight: bold; white-space: nowrap; color: #0f172a; }
    .data td.qty { text-align: right; white-space: nowrap; }
    .data tr.empty td { text-align: center; color: #64748b; padding: 14px 8px; background: #f8fafc; border: 1px dashed #cbd5e1; }
    .data tr.total td { background: #fffbeb; border-top: 2px solid #d97706; font-weight: bold; color: #78350f; font-size: 12px; padding-top: 8px; padding-bottom: 8px; }
    .data tr.total.settled td { background: #ecfdf5; border-top-color: #059669; color: #064e3b; }

    .thanks { margin-top: 16px; text-align: center; font-size: 10px; color: #475569; }
</style>
</head>
<body>
@include('pdf.partials.letterhead')
@php($n = fn ($v) => number_format((float) $v, 2))
@php($hasReturns = count($r['returns']) > 0)
@php($hasBalance = (float) $r['totals']['balance'] > 0)

    <table class="hero">
        <tr>
            <td>
                <div class="hero-eyebrow">Receipt</div>
                <div class="hero-title">{{ $r['sale_number'] }}</div>
                <div class="hero-store">{{ $store->name }}</div>
                <div class="hero-meta">Sold {{ $r['date'] }} &middot; Generated {{ $generatedAt }} (Lagos time)</div>
            </td>
        </tr>
    </table>

    <h2 class="sec-indigo">Customer</h2>
    <table class="cust">
        <tr><td><div class="k">Name</div><div class="v">{{ $r['customer'] }}</div></td></tr>
    </table>

    <h2 class="sec-violet">Items</h2>
    <table class="data">
        <thead><tr><th>Item</th><th class="r">Quantity</th><th class="r">Unit price</th><th class="r">Total</th></tr></thead>
        <tbody>
        @foreach ($r['items'] as $i)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $i['name'] }}</td><td class="qty">{{ $i['quantity'] }} {{ $i['unit'] }}</td><td class="val">&#8358;{{ $n($i['unit_price']) }}</td><td class="val">&#8358;{{ $n($i['line_total']) }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <h2 class="sec-emerald">Payments</h2>
    <table class="data">
        <thead><tr><th>Date</th><th>Method</th><th class="r">Amount</th></tr></thead>
        <tbody>
        @forelse ($r['payments'] as $p)
            <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $p['date'] }}</td><td>{{ $p['method'] }}</td><td class="val">&#8358;{{ $n($p['amount']) }}</td></tr>
        @empty
            <tr class="empty"><td colspan="3">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($hasReturns)
        <h2 class="sec-rose">Returns</h2>
        <table class="data">
            <thead><tr><th>Date</th><th>Item</th><th class="r">Qty</th><th class="r">Value</th></tr></thead>
            <tbody>
            @foreach ($r['returns'] as $x)
                <tr class="{{ $loop->even ? 'alt' : '' }}"><td>{{ $x['date'] }}</td><td>{{ $x['name'] }}</td><td class="qty">{{ $x['quantity'] }}</td><td class="val">&#8358;{{ $n($x['value']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2 class="sec-amber">Summary</h2>
    <table class="data">
        <tr><td>Sale total</td><td class="val">&#8358;{{ $n($r['totals']['total']) }}</td></tr>
        @if ($hasReturns)
            <tr class="alt"><td>Returned</td><td class="val">- &#8358;{{ $n($r['totals']['returned']) }}</td></tr>
            <tr><td>Net total</td><td class="val">&#8358;{{ $n($r['totals']['net']) }}</td></tr>
        @endif
        <tr class="alt"><td>Paid</td><td class="val">&#8358;{{ $n($r['totals']['paid']) }}</td></tr>
        <tr class="total {{ $hasBalance ? '' : 'settled' }}"><td>Balance</td><td class="val" style="color:inherit;">&#8358;{{ $n($r['totals']['balance']) }}</td></tr>
    </table>

    <div class="thanks">Thank you for your purchase.</div>
</body>
</html>
