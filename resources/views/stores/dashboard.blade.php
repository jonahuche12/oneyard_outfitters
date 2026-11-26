@extends('layouts.app')

@section('content')
@php
    $p = $performance;
    $latest = $remittance['latest'];
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
    $label = fn ($v) => ucfirst(str_replace('_', ' ', (string) $v));
    $date = fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y');
    $series = fn (array $byDay) => collect($byDay)
        ->map(fn ($v, $d) => ['label' => \Carbon\Carbon::parse($d)->format('d M'), 'value' => (float) $v])
        ->values()->all();
    $tones = [
        'indigo' => ['border-indigo-100 bg-indigo-50/70', 'text-indigo-700', 'text-indigo-950'],
        'emerald' => ['border-emerald-100 bg-emerald-50/70', 'text-emerald-700', 'text-emerald-950'],
        'amber' => ['border-amber-100 bg-amber-50/70', 'text-amber-700', 'text-amber-950'],
        'violet' => ['border-violet-100 bg-violet-50/70', 'text-violet-700', 'text-violet-950'],
        'rose' => ['border-rose-100 bg-rose-50/70', 'text-rose-700', 'text-rose-950'],
        'sky' => ['border-sky-100 bg-sky-50/70', 'text-sky-700', 'text-sky-950'],
        'slate' => ['border-slate-200 bg-slate-50', 'text-slate-600', 'text-slate-950'],
    ];
    $tiles = [
        ['Sales revenue', $naira($p['revenue']), $p['transactions'].' sales · average '.$naira($p['average_sale']), 'indigo'],
        ['Payments collected', $naira($p['collections']), 'Tips of '.$naira($p['tips']).' are kept separate', 'emerald'],
        ['Receivables (all time)', $naira($p['receivables']['total']), $p['receivables']['count'].' unpaid sales; tips excluded', 'amber'],
        ['Gross margin', $p['margin_percent'] === null ? '—' : $p['margin_percent'].'%', $naira($p['gross_margin']).' margin · cost of goods '.$naira($p['cost_of_goods_sold']).($p['uncosted_lines'] ? ' · '.$p['uncosted_lines'].' lines without cost excluded' : ''), 'violet'],
        ['Operating expenses', $naira($p['expenses']['operating']), 'Goods purchases '.$naira($p['expenses']['goods_purchase']).' and debt repayments '.$naira($p['expenses']['debt_repayment']).' shown separately', 'rose'],
        ['Stock at cost', $naira($inventory['value']), $inventory['items'].' items · '.$naira($inventory['quarantine_value']).' in quarantine', 'sky'],
    ];
    $statusBadge = [
        'closed' => ['Closed', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'open' => ['Open', 'bg-blue-50 text-blue-700 ring-blue-200'],
        'unclosed' => ['Not closed', 'bg-amber-50 text-amber-800 ring-amber-200'],
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Header and period filter --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">← Back to {{ $store->name }}</a>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store dashboard</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">{{ $store->name }} · {{ $store->code }} · Times shown in Lagos (WAT)</p>
        </div>
        <form method="GET" action="{{ route('stores.dashboard', $store) }}" class="grid gap-3 border-t border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-4">
            <div>
                <label for="from" class="block text-sm font-semibold text-slate-700">From</label>
                <input id="from" name="from" type="date" value="{{ $from }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
            <div>
                <label for="to" class="block text-sm font-semibold text-slate-700">To</label>
                <input id="to" name="to" type="date" value="{{ $to }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
            <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Apply</button>
        </form>
    </section>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    {{-- Attention items --}}
    @php
        $alerts = [];
        if ($latest && $latest['overdue']) {
            $alerts[] = ['red', $naira($latest['still_to_submit']).' counted at close on '.$date($latest['business_date']).' has not been submitted for remittance ('.$latest['days_since_close'].' days after close).'];
        }
        if (! empty($remittance['unclosed_past_days'])) {
            $alerts[] = ['amber', 'These past business days were never closed, so their balances cannot be reconciled: '.collect($remittance['unclosed_past_days'])->map($date)->implode(', ').'.'];
        }
        if ($stockAccountability['unexplained_items'] > 0) {
            $alerts[] = ['amber', $stockAccountability['unexplained_items'].' stock item(s) have a stock level that does not match the movement ledger. See Stock accountability below.'];
        }
        if (! empty($stockAccountability['unclassified_types'])) {
            $alerts[] = ['amber', 'Unrecognised stock movement types: '.implode(', ', $stockAccountability['unclassified_types']).'.'];
        }
    @endphp
    @foreach ($alerts as [$tone, $message])
        <div class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $tone === 'red' ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-900' }}" role="alert">
            <span class="mt-0.5 font-bold">!</span><span class="min-w-0 break-words">{{ $message }}</span>
        </div>
    @endforeach

    {{-- Key figures --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">
        @foreach ($tiles as [$title, $value, $note, $tone])
            <article class="rounded-xl border {{ $tones[$tone][0] }} p-3 shadow-sm sm:p-4">
                <p class="text-xs font-bold {{ $tones[$tone][1] }}">{{ $title }}</p>
                <p class="mt-1 break-words text-xl font-bold tabular-nums tracking-tight {{ $tones[$tone][2] }} sm:text-2xl">{{ $value }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $note }}</p>
            </article>
        @endforeach
    </div>

    {{-- Remittance to finance --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Remittance to finance</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Based on the latest closed business day. Not affected by the dates above.</p>
        </div>
        <div class="p-4 sm:p-6">
            @if (! $latest)
                <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-sm text-slate-500">No business day has been closed yet.</p>
            @else
                <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                    <div class="rounded-xl border {{ $tones['slate'][0] }} p-3">
                        <p class="text-xs font-bold {{ $tones['slate'][1] }}">Counted at close · {{ $date($latest['business_date']) }}</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-slate-950">{{ $naira($latest['closing_total']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">Cash {{ $naira($latest['closing_cash']) }} · Bank {{ $naira($latest['closing_bank']) }}</p>
                    </div>
                    <div class="rounded-xl border {{ $tones['emerald'][0] }} p-3">
                        <p class="text-xs font-bold {{ $tones['emerald'][1] }}">Confirmed by finance</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-emerald-950">{{ $naira($latest['confirmed']) }}</p>
                    </div>
                    <div class="rounded-xl border {{ $tones['sky'][0] }} p-3">
                        <p class="text-xs font-bold {{ $tones['sky'][1] }}">Submitted, awaiting review</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-sky-950">{{ $naira($latest['pending']) }}</p>
                        @if ($latest['rejected_count'] > 0)<p class="mt-1 text-xs text-slate-500">{{ $latest['rejected_count'] }} rejected earlier</p>@endif
                    </div>
                    <div class="rounded-xl border {{ $latest['overdue'] ? 'border-red-200 bg-red-50' : $tones['amber'][0] }} p-3">
                        <p class="text-xs font-bold {{ $latest['overdue'] ? 'text-red-700' : $tones['amber'][1] }}">Still to submit</p>
                        <p class="mt-1 text-lg font-bold tabular-nums {{ $latest['overdue'] ? 'text-red-800' : 'text-amber-950' }}">{{ $naira($latest['still_to_submit']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $latest['days_since_close'] }} days since close · flagged after {{ $remittance['flag_days'] }}</p>
                    </div>
                </div>
            @endif

            <h3 class="mt-6 text-sm font-semibold text-slate-800">In the selected period</h3>
            <div class="mt-2 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3 xl:grid-cols-6">
                @foreach ([
                    ['Funds confirmed', $movements['funds']['confirmed']],
                    ['Funds awaiting receipt', $movements['funds']['awaiting_confirmation']],
                    ['Fund requests pending', $movements['funds']['pending_requests']],
                    ['Remitted (confirmed)', $movements['remittances']['confirmed']],
                    ['Remitted (pending)', $movements['remittances']['pending']],
                    ['Remittances rejected', $movements['remittances']['rejected']],
                ] as [$name, $amount])
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <p class="text-xs text-slate-500">{{ $name }}</p>
                        <p class="font-semibold tabular-nums text-slate-900">{{ $naira($amount) }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-slate-500">The amount to remit is the counted closing balance of the latest closed day, less confirmed remittances. Fund requests and awaiting funds never count until the store confirms receipt.</p>
        </div>
    </section>

    {{-- Sales and collections charts --}}
    <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Revenue by day</h2></div>
            <div class="p-4 sm:p-6">
                @if (bccomp($p['revenue'], '0', 2) > 0)
                    <div class="relative h-64 w-full rounded-xl bg-slate-50 p-3">
                        <canvas data-store-chart="revenue" data-chart-data="{{ json_encode($series($p['revenue_by_day'])) }}" role="img" aria-label="Daily sales revenue chart"></canvas>
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-sm text-slate-500">No sales in this period.</p>
                @endif
            </div>
        </section>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Collections by day</h2></div>
            <div class="p-4 sm:p-6">
                @if (bccomp($p['collections'], '0', 2) > 0)
                    <div class="relative h-64 w-full rounded-xl bg-slate-50 p-3">
                        <canvas data-store-chart="collections" data-chart-data="{{ json_encode($series($p['collections_by_day'])) }}" role="img" aria-label="Daily payment collections chart"></canvas>
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-sm text-slate-500">No payments in this period.</p>
                @endif
                <h3 class="mt-5 text-sm font-semibold text-slate-800">By payment method</h3>
                <div class="mt-2 space-y-2">
                    @forelse ($p['collections_by_method'] as $method => $amount)
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm"><span class="text-slate-600">{{ $label($method) }}</span><span class="font-semibold tabular-nums">{{ $naira($amount) }}</span></div>
                    @empty
                        <p class="text-sm text-slate-500">No payments recorded.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    {{-- Units, margin and receivables --}}
    <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Sold by unit and margin</h2></div>
            <div class="overflow-x-auto p-4 sm:p-6">
                @if (empty($p['units_by_type']))
                    <p class="text-sm text-slate-500">No sales in this period.</p>
                @else
                    <table class="min-w-full text-left text-sm">
                        <thead><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500"><th class="py-2 pr-3">Unit</th><th class="px-3 py-2 text-right">Quantity</th><th class="px-3 py-2 text-right">Revenue</th><th class="px-3 py-2 text-right">Cost</th><th class="py-2 pl-3 text-right">Margin</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($p['units_by_type'] as $row)
                                <tr><td class="py-2 pr-3 font-medium capitalize">{{ $row['unit'] }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $qty($row['quantity']) }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $naira($row['revenue']) }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $naira($row['cost']) }}</td><td class="py-2 pl-3 text-right font-semibold tabular-nums">{{ $naira($row['margin']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="mt-3 text-xs text-slate-500">Quantities of different units are never added together. Margin uses the cost recorded at the time of each sale.</p>
                @endif
            </div>
        </section>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Receivables by age</h2></div>
            <div class="space-y-2 p-4 sm:p-6">
                @foreach ($p['receivables']['buckets'] as $bucket)
                    <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm"><span class="text-slate-600">{{ $bucket['label'] }} <span class="text-xs text-slate-400">({{ $bucket['count'] }} sales)</span></span><span class="font-semibold tabular-nums">{{ $naira($bucket['amount']) }}</span></div>
                @endforeach
                <p class="pt-1 text-xs text-slate-500">Age is counted from the sale date. Tips never reduce a balance.</p>
            </div>
        </section>
    </div>

    {{-- Expenses --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Expenses</h2></div>
        <div class="grid gap-5 p-4 sm:p-6 lg:grid-cols-2">
            <div class="space-y-2">
                @foreach ([['Total', $p['expenses']['total']], ['Operating', $p['expenses']['operating']], ['Goods purchases', $p['expenses']['goods_purchase']], ['Debt repayments', $p['expenses']['debt_repayment']]] as [$name, $amount])
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span class="text-slate-600">{{ $name }}</span><span class="font-semibold tabular-nums">{{ $naira($amount) }}</span></div>
                @endforeach
            </div>
            <div class="space-y-2">
                @forelse ($p['expenses']['by_category'] as $category => $amount)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span class="text-slate-600">{{ $label($category) }}</span><span class="font-semibold tabular-nums">{{ $naira($amount) }}</span></div>
                @empty
                    <p class="text-sm text-slate-500">No expenses in this period.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Daily reconciliation --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-white to-blue-50 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Daily cash reconciliation</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Opening + collections + funds confirmed after opening − expenses, compared with the counted close.</p>
        </div>
        <div class="p-4 sm:p-6">
            @if (empty($reconciliation))
                <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-sm text-slate-500">No business days recorded in this period.</p>
            @else
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50"><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-3">Date</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Opening</th><th class="px-3 py-3 text-right">+ Collected</th><th class="px-3 py-3 text-right">+ Funds</th><th class="px-3 py-3 text-right">− Expenses</th><th class="px-3 py-3 text-right">Expected</th><th class="px-3 py-3 text-right">Counted</th><th class="px-3 py-3 text-right">Variance</th><th class="px-3 py-3 text-right">Cash↔bank</th><th class="px-3 py-3 text-right">Remitted</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100 bg-white tabular-nums">
                            @foreach ($reconciliation as $r)
                                @php [$statusText, $statusClass] = $statusBadge[$r['status']]; @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 font-medium">{{ $date($r['business_date']) }}</td>
                                    <td class="px-3 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">{{ $statusText }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['opening_cash'], $r['opening_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['collected_cash'], $r['collected_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['funds_after_opening_cash'], $r['funds_after_opening_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['expenses_cash'], $r['expenses_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold">{{ $naira($r['expected_total']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold">{{ $r['counted_total'] === null ? '—' : $naira($r['counted_total']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">
                                        @if ($r['variance'] === null) — @elseif (bccomp($r['variance'], '0', 2) === 0) <span class="font-semibold text-emerald-700">Balanced</span> @else <span class="font-semibold text-red-700">{{ $naira($r['variance']) }}</span> @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right text-slate-500">{{ $r['moved_cash_bank'] === null ? '—' : $naira($r['moved_cash_bank']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira($r['remitted_confirmed']) }}@if ($r['remitted_pending'] !== '0.00')<span class="block text-xs text-sky-700">{{ $naira($r['remitted_pending']) }} pending</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-slate-500">Reconciliation is on the total of cash and bank. The cash↔bank column shows money moved between the two during the day (counted cash minus expected cash); it is not an error. A variance means the counted total differs from what the records explain.</p>
            @endif
        </div>
    </section>

    {{-- Stock accountability --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-sky-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Stock accountability</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Every movement since the store began, checked against the current stock level. Includes consigned stock.</p>
        </div>
        <div class="p-4 sm:p-6">
            <div class="mb-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                @foreach ($inventory['by_unit'] as $unit => $row)
                    <div class="rounded-lg bg-slate-50 px-3 py-2"><p class="text-xs capitalize text-slate-500">Available ({{ $unit }})</p><p class="font-semibold tabular-nums">{{ $qty($row['available']) }}</p>@if (bccomp($row['quarantined'], '0', 3) > 0)<p class="text-xs text-amber-700">{{ $qty($row['quarantined']) }} in quarantine</p>@endif</div>
                @endforeach
                <div class="rounded-lg bg-slate-50 px-3 py-2"><p class="text-xs text-slate-500">Out of stock</p><p class="font-semibold tabular-nums">{{ $inventory['out_of_stock'] }}</p></div>
            </div>
            @if (empty($stockAccountability['items']))
                <p class="text-sm text-slate-500">No stock recorded for this store.</p>
            @else
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50"><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500"><th class="px-3 py-3">Item</th><th class="px-3 py-3 text-right">Opening</th><th class="px-3 py-3 text-right">Added</th><th class="px-3 py-3 text-right">Received</th><th class="px-3 py-3 text-right">Sold</th><th class="px-3 py-3 text-right">Sent out</th><th class="px-3 py-3 text-right">Expected on hand</th><th class="px-3 py-3 text-right">Stock level</th><th class="px-3 py-3">Check</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 bg-white tabular-nums">
                            @foreach ($stockAccountability['items'] as $item)
                                <tr>
                                    <td class="px-3 py-3"><p class="font-medium text-slate-900">{{ $item['description'] }}</p><p class="text-xs capitalize text-slate-500">{{ $item['category'] }} · {{ $item['unit'] }}</p></td>
                                    <td class="px-3 py-3 text-right">{{ $qty($item['opening']) }}</td>
                                    <td class="px-3 py-3 text-right">{{ $qty($item['added']) }}</td>
                                    <td class="px-3 py-3 text-right">{{ $qty($item['received']) }}</td>
                                    <td class="px-3 py-3 text-right">{{ $qty($item['sold']) }}</td>
                                    <td class="px-3 py-3 text-right">{{ $qty($item['sent_out']) }}</td>
                                    <td class="px-3 py-3 text-right font-semibold">{{ $qty($item['computed_available']) }}</td>
                                    <td class="px-3 py-3 text-right font-semibold">{{ $qty($item['level_available']) }}</td>
                                    <td class="px-3 py-3">
                                        @if ($item['balanced']) <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Balanced</span>
                                        @else <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-200">Differs by {{ $qty(bccomp($item['difference'], '0', 3) !== 0 ? $item['difference'] : $item['quarantine_difference']) }}</span> @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <h3 class="mt-5 text-sm font-semibold text-slate-800">Stock value at cost by category</h3>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @forelse ($inventory['by_category'] as $category => $amount)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm"><span class="text-slate-600">{{ $category }}</span><span class="font-semibold tabular-nums">{{ $naira($amount) }}</span></div>
                @empty
                    <p class="text-sm text-slate-500">No stock balances.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Top items --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Top items by revenue</h2>
            <a href="{{ route('stock.index', ['store_id' => $store->id]) }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">View stock →</a>
        </div>
        <div class="overflow-x-auto p-4 sm:p-6">
            @if (empty($p['top_items']))
                <p class="text-sm text-slate-500">No sales in this period.</p>
            @else
                <table class="min-w-full text-left text-sm">
                    <thead><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500"><th class="py-2 pr-3">Item</th><th class="px-3 py-2 text-right">Sold</th><th class="px-3 py-2 text-right">Revenue</th><th class="px-3 py-2 text-right">Avg price</th><th class="px-3 py-2 text-right">Margin</th><th class="py-2 pl-3 text-right">Available</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @foreach ($p['top_items'] as $item)
                            <tr><td class="py-2 pr-3"><p class="font-medium text-slate-900">{{ $item['description'] }}</p><p class="text-xs capitalize text-slate-500">{{ $item['category'] }} · {{ $item['unit'] }}</p></td><td class="px-3 py-2 text-right">{{ $qty($item['quantity']) }}</td><td class="px-3 py-2 text-right">{{ $naira($item['revenue']) }}</td><td class="px-3 py-2 text-right">{{ $naira($item['average_price']) }}</td><td class="px-3 py-2 text-right">{{ $item['cost'] === null ? '—' : $naira(bcsub($item['revenue'], $item['cost'], 2)) }}</td><td class="py-2 pl-3 text-right">{{ $item['available'] === null ? '—' : $qty($item['available']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>

    {{-- Recent activity --}}
    <div class="grid gap-5 sm:gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Recent sales</h2></div>
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['sales'] as $sale)
                    <div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $sale['number'] }}</p><p class="text-xs text-slate-500">{{ $sale['customer'] }} · {{ $sale['at'] }}</p></div><p class="whitespace-nowrap text-sm font-bold tabular-nums">{{ $naira($sale['amount']) }}</p></div>
                @empty
                    <p class="py-4 text-sm text-slate-500">No sales in this period.</p>
                @endforelse
            </div>
        </section>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Recent payments</h2></div>
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['payments'] as $payment)
                    <div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $payment['number'] }}</p><p class="text-xs text-slate-500">{{ $label($payment['method']) }} · {{ $payment['at'] }}@if ($payment['tip'] !== '0.00') · tip {{ $naira($payment['tip']) }}@endif</p></div><p class="whitespace-nowrap text-sm font-bold tabular-nums text-emerald-800">{{ $naira($payment['amount']) }}</p></div>
                @empty
                    <p class="py-4 text-sm text-slate-500">No payments in this period.</p>
                @endforelse
            </div>
        </section>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Recent expenses</h2></div>
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['expenses'] as $expense)
                    <div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $expense['description'] }}</p><p class="text-xs text-slate-500">{{ $label($expense['category']) }} · {{ $expense['date'] }}</p></div><p class="whitespace-nowrap text-sm font-bold tabular-nums text-rose-800">{{ $naira($expense['amount']) }}</p></div>
                @empty
                    <p class="py-4 text-sm text-slate-500">No expenses in this period.</p>
                @endforelse
            </div>
        </section>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6"><h2 class="text-base font-bold text-slate-900 sm:text-lg">Recent stock movements</h2></div>
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['movements'] as $movement)
                    <div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $movement['item'] }}</p><p class="text-xs text-slate-500">{{ $movement['label'] }} · {{ $movement['at'] }}</p></div><p class="whitespace-nowrap text-sm font-bold tabular-nums {{ $movement['direction'] === 'in' ? 'text-emerald-800' : ($movement['direction'] === 'out' ? 'text-rose-800' : 'text-slate-700') }}">{{ $movement['direction'] === 'in' ? '+' : ($movement['direction'] === 'out' ? '−' : '') }}{{ $qty($movement['quantity']) }} <span class="text-xs font-normal">{{ $movement['unit'] }}</span></p></div>
                @empty
                    <p class="py-4 text-sm text-slate-500">No stock movements in this period.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
