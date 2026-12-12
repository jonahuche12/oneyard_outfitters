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

    // Semantic tone map (full literal classes so Tailwind can detect them).
    $tones = [
        'indigo'  => ['card' => 'border-indigo-100 bg-gradient-to-br from-indigo-50 to-white',   'label' => 'text-indigo-700',  'value' => 'text-indigo-950',  'chip' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',   'strip' => 'bg-gradient-to-r from-indigo-50 via-white to-slate-50'],
        'emerald' => ['card' => 'border-emerald-100 bg-gradient-to-br from-emerald-50 to-white', 'label' => 'text-emerald-700', 'value' => 'text-emerald-950', 'chip' => 'bg-emerald-100 text-emerald-700 ring-emerald-200', 'strip' => 'bg-gradient-to-r from-emerald-50 via-white to-slate-50'],
        'blue'    => ['card' => 'border-blue-100 bg-gradient-to-br from-blue-50 to-white',       'label' => 'text-blue-700',    'value' => 'text-blue-950',    'chip' => 'bg-blue-100 text-blue-700 ring-blue-200',         'strip' => 'bg-gradient-to-r from-blue-50 via-white to-slate-50'],
        'amber'   => ['card' => 'border-amber-100 bg-gradient-to-br from-amber-50 to-white',     'label' => 'text-amber-700',   'value' => 'text-amber-950',   'chip' => 'bg-amber-100 text-amber-700 ring-amber-200',      'strip' => 'bg-gradient-to-r from-amber-50 via-white to-slate-50'],
        'violet'  => ['card' => 'border-violet-100 bg-gradient-to-br from-violet-50 to-white',   'label' => 'text-violet-700',  'value' => 'text-violet-950',  'chip' => 'bg-violet-100 text-violet-700 ring-violet-200',   'strip' => 'bg-gradient-to-r from-violet-50 via-white to-slate-50'],
        'rose'    => ['card' => 'border-rose-100 bg-gradient-to-br from-rose-50 to-white',       'label' => 'text-rose-700',    'value' => 'text-rose-950',    'chip' => 'bg-rose-100 text-rose-700 ring-rose-200',         'strip' => 'bg-gradient-to-r from-rose-50 via-white to-slate-50'],
        'sky'     => ['card' => 'border-sky-100 bg-gradient-to-br from-sky-50 to-white',         'label' => 'text-sky-700',     'value' => 'text-sky-950',     'chip' => 'bg-sky-100 text-sky-700 ring-sky-200',            'strip' => 'bg-gradient-to-r from-sky-50 via-white to-slate-50'],
        'slate'   => ['card' => 'border-slate-200 bg-slate-50',                                  'label' => 'text-slate-600',   'value' => 'text-slate-950',   'chip' => 'bg-slate-100 text-slate-600 ring-slate-200',      'strip' => 'bg-gradient-to-r from-slate-50 via-white to-slate-50'],
    ];

    // Icon set: 24x24, stroke 1.8, currentColor.
    $paths = [
        'back'     => '<path d="m15 18-6-6 6-6"/><path d="M20 12H9"/>',
        'dashboard'=> '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'chart'    => '<path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/>',
        'trend'    => '<path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
        'cash'     => '<path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/>',
        'bank'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/>',
        'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'percent'  => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/>',
        'receipt'  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/>',
        'box'      => '<path d="m21 8-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>',
        'send'     => '<path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/>',
        'scale'    => '<path d="M12 3v18M5 7h14"/><path d="m5 7-3 7a3 3 0 0 0 6 0L5 7ZM19 7l-3 7a3 3 0 0 0 6 0l-3-7Z"/>',
        'layers'   => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'trophy'   => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'cart'     => '<path d="M4 4h2l2.2 11h9.5l2-7H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
        'alert'    => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'inbox'    => '<path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/>',
    ];
    $icon = fn (string $name, string $class = 'h-5 w-5') => '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';

    // Standard section header strip.
    $head = fn (string $ic, string $tone, string $title, ?string $desc = null) =>
        '<div class="flex items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6 '.$tones[$tone]['strip'].'">'
        .'<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 '.$tones[$tone]['chip'].'">'.$icon($ic).'</span>'
        .'<div class="min-w-0"><h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">'.e($title).'</h2>'
        .($desc ? '<p class="mt-0.5 text-xs text-slate-500 sm:text-sm">'.e($desc).'</p>' : '')
        .'</div></div>';

    $tiles = [
        ['Sales revenue', $naira($p['revenue']), $p['transactions'].' sales · average '.$naira($p['average_sale']), 'indigo', 'trend'],
        ['Payments collected', $naira($p['collections']), 'Tips of '.$naira($p['tips']).' are kept separate', 'emerald', 'cash'],
        ['Receivables (all time)', $naira($p['receivables']['total']), $p['receivables']['count'].' unpaid sales; tips excluded', 'amber', 'clock'],
        ['Gross margin', $p['margin_percent'] === null ? '—' : $p['margin_percent'].'%', $naira($p['gross_margin']).' margin · cost of goods '.$naira($p['cost_of_goods_sold']).($p['uncosted_lines'] ? ' · '.$p['uncosted_lines'].' lines without cost excluded' : ''), 'violet', 'percent'],
        ['Operating expenses', $naira($p['expenses']['operating']), 'Goods purchases '.$naira($p['expenses']['goods_purchase']).' and debt repayments '.$naira($p['expenses']['debt_repayment']).' shown separately', 'rose', 'receipt'],
        ['Stock at cost', $naira($inventory['value']), $inventory['items'].' items · '.$naira($inventory['quarantine_value']).' in quarantine', 'sky', 'box'],
    ];
    if (! ($canViewProfit ?? false)) {
        $tiles = array_values(array_filter($tiles, fn ($tile) => $tile[0] !== 'Gross margin'));
    }

    $statusBadge = [
        'closed' => ['Closed', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'open' => ['Open', 'bg-blue-50 text-blue-700 ring-blue-200'],
        'unclosed' => ['Not closed', 'bg-amber-50 text-amber-800 ring-amber-200'],
    ];

    // Shared cell renderers (used by both the mobile cards and the desktop tables).
    $varianceCell = fn ($r) => $r['variance'] === null
        ? '—'
        : (bccomp($r['variance'], '0', 2) === 0
            ? '<span class="font-semibold text-emerald-700">Balanced</span>'
            : '<span class="font-semibold text-red-700">'.$naira($r['variance']).'</span>');

    $checkBadge = fn ($item) => $item['balanced']
        ? '<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Balanced</span>'
        : '<span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-200">Differs by '.$qty(bccomp($item['difference'], '0', 3) !== 0 ? $item['difference'] : $item['quarantine_difference']).'</span>';

    $emptyState = 'flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-sm text-slate-500';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and period filter --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                {!! $icon('back', 'h-4 w-4') !!}
                Back to {{ $store->name }}
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2 sm:mt-4">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    {!! $icon('dashboard', 'h-3.5 w-3.5') !!}
                    Dashboard
                </span>
                <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[10px] font-bold text-cyan-300 sm:text-xs">{{ $store->name }}</span>
                <span class="rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-slate-200 sm:text-xs">{{ $store->code }}</span>
            </div>

            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store dashboard</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">{{ $store->name }} · {{ $store->code }} · Times shown in Lagos (WAT)</p>
        </div>

        <form method="GET" action="{{ route('stores.dashboard', $store) }}" class="grid gap-3 border-t border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:gap-4 sm:p-4">
            <div>
                <label for="from" class="block text-sm font-semibold text-indigo-800">From</label>
                <input id="from" name="from" type="date" value="{{ $from }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
            <div>
                <label for="to" class="block text-sm font-semibold text-indigo-800">To</label>
                <input id="to" name="to" type="date" value="{{ $to }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
            <div class="flex items-stretch gap-2"><button type="submit" class="oy-btn oy-btn-primary min-w-0 flex-1 justify-center sm:flex-none">Apply</button><button type="button" onclick="document.getElementById('pdf-lock-dashboard').showModal()" title="Download dashboard PDF" aria-label="Download dashboard PDF" class="inline-flex min-h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-rose-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 11v5M9.5 13.5 12 16l2.5-2.5"/></svg></button></div>
        </form>
    </section>

    {{-- Feedback --}}
    @if ($errors->any())
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <span class="mt-0.5 shrink-0">{!! $icon('alert', 'h-5 w-5') !!}</span>
            <span class="min-w-0 break-words">{{ $errors->first() }}</span>
        </div>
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
            <span class="mt-0.5 shrink-0">{!! $icon('alert', 'h-5 w-5') !!}</span>
            <span class="min-w-0 break-words">{{ $message }}</span>
        </div>
    @endforeach

    {{-- Key figures: 2 per row on phones with compact type, larger from sm up --}}
    <section aria-label="Key figures" class="grid grid-cols-2 gap-2 sm:gap-4 xl:grid-cols-3">
        @foreach ($tiles as [$title, $value, $note, $tone, $ic])
            <article class="min-w-0 overflow-hidden rounded-xl border p-2.5 shadow-sm sm:p-4 {{ $tones[$tone]['card'] }}">
                <div class="flex items-start justify-between gap-2">
                    <p class="min-w-0 text-[10px] font-bold uppercase leading-tight tracking-wide sm:text-[11px] {{ $tones[$tone]['label'] }}">{{ $title }}</p>
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg sm:h-10 sm:w-10 {{ explode(' ring-', $tones[$tone]['chip'])[0] }}">{!! $icon($ic, 'h-4 w-4 sm:h-5 sm:w-5') !!}</span>
                </div>
                <p class="mt-1.5 break-words text-base font-bold tabular-nums tracking-tight sm:mt-2 sm:text-2xl {{ $tones[$tone]['value'] }}">{{ $value }}</p>
                <p class="mt-1.5 text-[10px] leading-snug text-slate-500 sm:mt-3 sm:text-xs">{{ $note }}</p>
            </article>
        @endforeach
    </section>

    {{-- Remittance to finance --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {!! $head('send', 'indigo', 'Remittance to finance', 'Based on the latest closed business day. Not affected by the dates above.') !!}
        <div class="p-3 sm:p-5">
            @if (! $latest)
                <p class="{{ $emptyState }}">
                    <span class="text-slate-400">{!! $icon('inbox', 'h-6 w-6') !!}</span>
                    No business day has been closed yet.
                </p>
            @else
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="min-w-0 rounded-xl border p-3 shadow-sm sm:p-4 {{ $tones['slate']['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wide {{ $tones['slate']['label'] }}">Counted at close · {{ $date($latest['business_date']) }}</p>
                        <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-slate-950 sm:text-xl">{{ $naira($latest['closing_total']) }}</p>
                        <p class="mt-2 text-xs text-slate-500">Cash {{ $naira($latest['closing_cash']) }} · Bank {{ $naira($latest['closing_bank']) }}</p>
                    </article>
                    <article class="min-w-0 rounded-xl border p-3 shadow-sm sm:p-4 {{ $tones['emerald']['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wide {{ $tones['emerald']['label'] }}">Confirmed by finance</p>
                        <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950 sm:text-xl">{{ $naira($latest['confirmed']) }}</p>
                    </article>
                    <article class="min-w-0 rounded-xl border p-3 shadow-sm sm:p-4 {{ $tones['sky']['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wide {{ $tones['sky']['label'] }}">Submitted, awaiting review</p>
                        <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-sky-950 sm:text-xl">{{ $naira($latest['pending']) }}</p>
                        @if ($latest['rejected_count'] > 0)<p class="mt-2 text-xs text-slate-500">{{ $latest['rejected_count'] }} rejected earlier</p>@endif
                    </article>
                    <article class="min-w-0 rounded-xl border p-3 shadow-sm sm:p-4 {{ $latest['overdue'] ? 'border-red-200 bg-red-50' : $tones['amber']['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wide {{ $latest['overdue'] ? 'text-red-700' : $tones['amber']['label'] }}">Still to submit</p>
                        <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight sm:text-xl {{ $latest['overdue'] ? 'text-red-800' : 'text-amber-950' }}">{{ $naira($latest['still_to_submit']) }}</p>
                        <p class="mt-2 text-xs text-slate-500">{{ $latest['days_since_close'] }} days since close · flagged after {{ $remittance['flag_days'] }}</p>
                    </article>
                </div>
            @endif

            @include('stores.partials.chart', ['config' => $charts['remittance'], 'title' => 'Latest close: remitted vs still to submit', 'height' => 'h-72', 'note' => ($charts['remittance']['over_remitted'] ?? false) ? 'Confirmed and pending remittances together exceed the counted close.' : null])
            @include('stores.partials.chart', ['config' => $charts['remitted_by_day'], 'title' => 'Counted close vs remitted, by day'])

            <div class="mt-5 border-t border-slate-100 pt-4">
                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">In the selected period</h3>
                <div class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2 sm:gap-3 xl:grid-cols-3">
                    @foreach ([
                        ['Funds confirmed', $movements['funds']['confirmed']],
                        ['Funds awaiting receipt', $movements['funds']['awaiting_confirmation']],
                        ['Fund requests pending', $movements['funds']['pending_requests']],
                        ['Remitted (confirmed)', $movements['remittances']['confirmed']],
                        ['Remitted (pending)', $movements['remittances']['pending']],
                        ['Remittances rejected', $movements['remittances']['rejected']],
                    ] as [$name, $amount])
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                            <span class="text-xs text-slate-500 sm:text-sm">{{ $name }}</span>
                            <span class="font-semibold tabular-nums text-slate-900">{{ $naira($amount) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                <span class="mt-0.5 shrink-0 text-slate-400">{!! $icon('info', 'h-4 w-4') !!}</span>
                <p>The amount to remit is the counted closing balance of the latest closed day, less confirmed remittances. Fund requests and awaiting funds never count until the store confirms receipt.</p>
            </div>
        </div>
    </section>

    {{-- Sales and collections charts --}}
    <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('trend', 'indigo', 'Revenue by day') !!}
            <div class="p-3 sm:p-5">
                @if (bccomp($p['revenue'], '0', 2) > 0)
                    <div class="relative h-64 w-full rounded-xl bg-slate-50 p-3">
                        <canvas data-store-chart="revenue" data-chart-data="{{ json_encode($series($p['revenue_by_day'])) }}" role="img" aria-label="Daily sales revenue chart"></canvas>
                    </div>
                @else
                    <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('chart', 'h-6 w-6') !!}</span>No sales in this period.</p>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('cash', 'emerald', 'Collections by day') !!}
            <div class="p-3 sm:p-5">
                @if (bccomp($p['collections'], '0', 2) > 0)
                    <div class="relative h-64 w-full rounded-xl bg-slate-50 p-3">
                        <canvas data-store-chart="collections" data-chart-data="{{ json_encode($series($p['collections_by_day'])) }}" role="img" aria-label="Daily payment collections chart"></canvas>
                    </div>
                @else
                    <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('cash', 'h-6 w-6') !!}</span>No payments in this period.</p>
                @endif

                <h3 class="mt-5 text-[11px] font-bold uppercase tracking-wider text-slate-500">By payment method</h3>
                <div class="mt-2 space-y-2">
                    @forelse ($p['collections_by_method'] as $method => $amount)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                            <span class="text-slate-600">{{ $label($method) }}</span>
                            <span class="font-semibold tabular-nums">{{ $naira($amount) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No payments recorded.</p>
                    @endforelse
                </div>
                @include('stores.partials.chart', ['config' => $charts['payment_methods'], 'title' => 'Payment methods'])
            </div>
        </section>
    </div>

    {{-- Units, margin and receivables --}}
    <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">
        @if ($canViewProfit ?? false)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('percent', 'violet', 'Sold by unit and margin') !!}
            <div class="p-3 sm:p-5">
                @if (empty($p['units_by_type']))
                    <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('box', 'h-6 w-6') !!}</span>No sales in this period.</p>
                @else
                    {{-- Mobile cards --}}
                    <div data-mobile-list class="space-y-3">
                        @foreach ($p['units_by_type'] as $row)
                            <article class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold capitalize text-slate-900">{{ $row['unit'] }}</p>
                                    <p class="text-sm font-bold tabular-nums text-violet-800">{{ $naira($row['margin']) }}<span class="ml-1 text-[11px] font-semibold uppercase text-slate-400">margin</span></p>
                                </div>
                                <dl class="mt-2 grid grid-cols-3 gap-2 text-xs">
                                    <div><dt class="text-slate-500">Quantity</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $qty($row['quantity']) }}</dd></div>
                                    <div><dt class="text-slate-500">Revenue</dt><dd class="break-words font-semibold tabular-nums text-slate-900">{{ $naira($row['revenue']) }}</dd></div>
                                    <div><dt class="text-slate-500">Cost</dt><dd class="break-words font-semibold tabular-nums text-slate-900">{{ $naira($row['cost']) }}</dd></div>
                                </dl>
                            </article>
                        @endforeach
                    </div>

                    {{-- Desktop table --}}
                    <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50"><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500"><th class="px-3 py-3">Unit</th><th class="px-3 py-3 text-right">Quantity</th><th class="px-3 py-3 text-right">Revenue</th><th class="px-3 py-3 text-right">Cost</th><th class="px-3 py-3 text-right">Margin</th></tr></thead>
                            <tbody class="divide-y divide-slate-100 bg-white tabular-nums">
                                @foreach ($p['units_by_type'] as $row)
                                    <tr><td class="px-3 py-2.5 font-medium capitalize">{{ $row['unit'] }}</td><td class="px-3 py-2.5 text-right">{{ $qty($row['quantity']) }}</td><td class="px-3 py-2.5 text-right">{{ $naira($row['revenue']) }}</td><td class="px-3 py-2.5 text-right">{{ $naira($row['cost']) }}</td><td class="px-3 py-2.5 text-right font-semibold">{{ $naira($row['margin']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                        <span class="mt-0.5 shrink-0 text-slate-400">{!! $icon('info', 'h-4 w-4') !!}</span>
                        <p>Quantities of different units are never added together. Margin uses the cost recorded at the time of each sale.</p>
                    </div>
                    @include('stores.partials.chart', ['config' => $charts['margin_by_unit'], 'title' => 'Revenue, cost and margin by unit'])
                @endif
            </div>
        </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('clock', 'amber', 'Receivables by age') !!}
            <div class="space-y-2 p-3 sm:p-5">
                @foreach ($p['receivables']['buckets'] as $bucket)
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                        <span class="min-w-0 text-slate-600">{{ $bucket['label'] }} <span class="text-xs text-slate-400">({{ $bucket['count'] }} sales)</span></span>
                        <span class="shrink-0 font-semibold tabular-nums">{{ $naira($bucket['amount']) }}</span>
                    </div>
                @endforeach
                <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                    <span class="mt-0.5 shrink-0 text-slate-400">{!! $icon('info', 'h-4 w-4') !!}</span>
                    <p>Age is counted from the sale date. Tips never reduce a balance.</p>
                </div>
                @include('stores.partials.chart', ['config' => $charts['receivables_age'], 'title' => 'Receivables by age'])
            </div>
        </section>
    </div>

    {{-- Expenses --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {!! $head('receipt', 'rose', 'Expenses') !!}
        <div class="grid gap-5 p-3 sm:p-5 lg:grid-cols-2">
            <div class="space-y-2">
                @foreach ([['Total', $p['expenses']['total']], ['Operating', $p['expenses']['operating']], ['Goods purchases', $p['expenses']['goods_purchase']], ['Debt repayments', $p['expenses']['debt_repayment']]] as [$name, $amount])
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                        <span class="text-slate-600">{{ $name }}</span>
                        <span class="font-semibold tabular-nums">{{ $naira($amount) }}</span>
                    </div>
                @endforeach
            </div>
            <div class="space-y-2">
                @forelse ($p['expenses']['by_category'] as $category => $amount)
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                        <span class="min-w-0 break-words text-slate-600">{{ $label($category) }}</span>
                        <span class="shrink-0 font-semibold tabular-nums">{{ $naira($amount) }}</span>
                    </div>
                @empty
                    <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('receipt', 'h-6 w-6') !!}</span>No expenses in this period.</p>
                @endforelse
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                @include('stores.partials.chart', ['config' => $charts['expenses_category'], 'title' => 'Expenses by category', 'height' => 'h-72'])
                @include('stores.partials.chart', ['config' => $charts['expense_types'], 'title' => 'Operating, goods and debt', 'height' => 'h-72'])
            </div>
        </div>
    </section>

    {{-- Daily reconciliation --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {!! $head('scale', 'emerald', 'Daily cash reconciliation', 'Opening + collections + funds confirmed after opening − expenses, compared with the counted close.') !!}
        <div class="p-3 sm:p-5">
            @if (empty($reconciliation))
                <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('calendar', 'h-6 w-6') !!}</span>No business days recorded in this period.</p>
            @else
                {{-- Mobile cards --}}
                <div data-mobile-list class="space-y-3">
                    @foreach ($reconciliation as $r)
                        @php [$statusText, $statusClass] = $statusBadge[$r['status']]; @endphp
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-semibold text-slate-900">{{ $date($r['business_date']) }}</p>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">{{ $statusText }}</span>
                            </div>
                            <dl class="mt-3 grid grid-cols-3 gap-2 rounded-lg bg-slate-50 p-2.5 text-xs">
                                <div><dt class="text-slate-500">Expected</dt><dd class="break-words font-bold tabular-nums text-slate-900">{{ $naira($r['expected_total']) }}</dd></div>
                                <div><dt class="text-slate-500">Counted</dt><dd class="break-words font-bold tabular-nums text-slate-900">{{ $r['counted_total'] === null ? '—' : $naira($r['counted_total']) }}</dd></div>
                                <div><dt class="text-slate-500">Variance</dt><dd class="break-words font-bold tabular-nums">{!! $varianceCell($r) !!}</dd></div>
                            </dl>
                            <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                <div><dt class="text-slate-500">Opening</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $naira(bcadd($r['opening_cash'], $r['opening_bank'], 2)) }}</dd></div>
                                <div><dt class="text-slate-500">+ Collected</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $naira(bcadd($r['collected_cash'], $r['collected_bank'], 2)) }}</dd></div>
                                <div><dt class="text-slate-500">+ Credit repaid</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $naira(bcadd($r['credit_repayments_cash'], $r['credit_repayments_bank'], 2)) }}</dd></div>
                                <div><dt class="text-slate-500">+ Funds</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $naira(bcadd($r['funds_after_opening_cash'], $r['funds_after_opening_bank'], 2)) }}</dd></div>
                                <div><dt class="text-slate-500">− Expenses</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $naira(bcadd($r['expenses_cash'], $r['expenses_bank'], 2)) }}</dd></div>
                                <div><dt class="text-slate-500">Cash↔bank</dt><dd class="font-semibold tabular-nums text-slate-600">{{ $r['moved_cash_bank'] === null ? '—' : $naira($r['moved_cash_bank']) }}</dd></div>
                                <div>
                                    <dt class="text-slate-500">Remitted</dt>
                                    <dd class="font-semibold tabular-nums text-slate-900">{{ $naira($r['remitted_confirmed']) }}@if ($r['remitted_pending'] !== '0.00')<span class="block text-xs font-normal text-sky-700">{{ $naira($r['remitted_pending']) }} pending</span>@endif</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50"><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-3">Date</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Opening</th><th class="px-3 py-3 text-right">+ Collected</th><th class="px-3 py-3 text-right">+ Credit repaid</th><th class="px-3 py-3 text-right">+ Funds</th><th class="px-3 py-3 text-right">− Expenses</th><th class="px-3 py-3 text-right">Expected</th><th class="px-3 py-3 text-right">Counted</th><th class="px-3 py-3 text-right">Variance</th><th class="px-3 py-3 text-right">Cash↔bank</th><th class="px-3 py-3 text-right">Remitted</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100 bg-white tabular-nums">
                            @foreach ($reconciliation as $r)
                                @php [$statusText, $statusClass] = $statusBadge[$r['status']]; @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 font-medium">{{ $date($r['business_date']) }}</td>
                                    <td class="px-3 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">{{ $statusText }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['opening_cash'], $r['opening_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['collected_cash'], $r['collected_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['credit_repayments_cash'], $r['credit_repayments_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['funds_after_opening_cash'], $r['funds_after_opening_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira(bcadd($r['expenses_cash'], $r['expenses_bank'], 2)) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold">{{ $naira($r['expected_total']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold">{{ $r['counted_total'] === null ? '—' : $naira($r['counted_total']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{!! $varianceCell($r) !!}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right text-slate-500">{{ $r['moved_cash_bank'] === null ? '—' : $naira($r['moved_cash_bank']) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ $naira($r['remitted_confirmed']) }}@if ($r['remitted_pending'] !== '0.00')<span class="block text-xs text-sky-700">{{ $naira($r['remitted_pending']) }} pending</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                    <span class="mt-0.5 shrink-0 text-slate-400">{!! $icon('info', 'h-4 w-4') !!}</span>
                    <p>Reconciliation is on the total of cash and bank. The cash↔bank column shows money moved between the two during the day (counted cash minus expected cash); it is not an error. A variance means the counted total differs from what the records explain.</p>
                </div>
                @include('stores.partials.chart', ['config' => $charts['expected_vs_counted'], 'title' => 'Expected vs counted total, by day'])
            @endif
        </div>
    </section>

    {{-- Stock accountability --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {!! $head('layers', 'sky', 'Stock accountability', 'Every movement since the store began, checked against the current stock level. Includes consigned stock.') !!}
        <div class="p-3 sm:p-5">
            <div class="mb-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                @foreach ($inventory['by_unit'] as $unit => $row)
                    <div class="rounded-xl border p-3 {{ $tones['sky']['card'] }}">
                        <p class="text-[11px] font-bold uppercase tracking-wide capitalize {{ $tones['sky']['label'] }}">Available ({{ $unit }})</p>
                        <p class="mt-1 text-lg font-bold tabular-nums text-sky-950">{{ $qty($row['available']) }}</p>
                        @if (bccomp($row['quarantined'], '0', 3) > 0)<p class="mt-1 text-xs text-amber-700">{{ $qty($row['quarantined']) }} in quarantine</p>@endif
                    </div>
                @endforeach
                <div class="rounded-xl border p-3 {{ $tones['slate']['card'] }}">
                    <p class="text-[11px] font-bold uppercase tracking-wide {{ $tones['slate']['label'] }}">Out of stock</p>
                    <p class="mt-1 text-lg font-bold tabular-nums text-slate-950">{{ $inventory['out_of_stock'] }}</p>
                </div>
            </div>

            @if (empty($stockAccountability['items']))
                <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('box', 'h-6 w-6') !!}</span>No stock recorded for this store.</p>
            @else
                {{-- Mobile cards --}}
                <div data-mobile-list class="space-y-3">
                    @foreach ($stockAccountability['items'] as $item)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words font-semibold text-slate-900">{{ $item['description'] }}</p>
                                    <p class="text-xs capitalize text-slate-500">{{ $item['category'] }} · {{ $item['unit'] }}</p>
                                </div>
                                <span class="shrink-0">{!! $checkBadge($item) !!}</span>
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-slate-50 p-2.5 text-xs">
                                <div><dt class="text-slate-500">Expected on hand</dt><dd class="text-sm font-bold tabular-nums text-slate-900">{{ $qty($item['computed_available']) }}</dd></div>
                                <div><dt class="text-slate-500">Stock level</dt><dd class="text-sm font-bold tabular-nums text-slate-900">{{ $qty($item['level_available']) }}</dd></div>
                            </dl>
                            <dl class="mt-3 grid grid-cols-5 gap-2 text-xs">
                                <div><dt class="text-slate-500">Opening</dt><dd class="font-semibold tabular-nums">{{ $qty($item['opening']) }}</dd></div>
                                <div><dt class="text-slate-500">Added</dt><dd class="font-semibold tabular-nums">{{ $qty($item['added']) }}</dd></div>
                                <div><dt class="text-slate-500">Received</dt><dd class="font-semibold tabular-nums">{{ $qty($item['received']) }}</dd></div>
                                <div><dt class="text-slate-500">Sold</dt><dd class="font-semibold tabular-nums">{{ $qty($item['sold']) }}</dd></div>
                                <div><dt class="text-slate-500">Sent out</dt><dd class="font-semibold tabular-nums">{{ $qty($item['sent_out']) }}</dd></div>
                            </dl>
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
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
                                    <td class="px-3 py-3">{!! $checkBadge($item) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <h3 class="mt-5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Stock value at cost by category</h3>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @forelse ($inventory['by_category'] as $category => $amount)
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-sm">
                        <span class="min-w-0 break-words text-slate-600">{{ $category }}</span>
                        <span class="shrink-0 font-semibold tabular-nums">{{ $naira($amount) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No stock balances.</p>
                @endforelse
            </div>

            @include('stores.partials.chart', ['config' => $charts['stock_value'], 'title' => 'Stock value at cost by category', 'height' => 'h-72'])
            @foreach ($charts['stock_comparison'] as $unit => $config)
                @include('stores.partials.chart', ['config' => $config, 'title' => 'Expected on hand vs stock level ('.$unit.')', 'height' => 'h-80'])
            @endforeach
            @foreach ($charts['stock_movements'] as $unit => $config)
                @include('stores.partials.chart', ['config' => $config, 'title' => 'Stock movement mix ('.$unit.')', 'height' => 'h-80'])
            @endforeach
        </div>
    </section>

    {{-- Top items --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-6 {{ $tones['violet']['strip'] }}">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $tones['violet']['chip'] }}">{!! $icon('trophy') !!}</span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Top items by revenue</h2>
            </div>
            <a href="{{ route('stock.index', ['store_id' => $store->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50 hover:text-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                View stock {!! $icon('arrow', 'h-4 w-4') !!}
            </a>
        </div>
        <div class="p-3 sm:p-5">
            @include('stores.partials.chart', ['config' => $charts['top_items'], 'title' => 'Revenue by item (top 15)', 'height' => 'h-96'])
            @if (empty($p['top_items']))
                <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('trophy', 'h-6 w-6') !!}</span>No sales in this period.</p>
            @else
                {{-- Mobile cards --}}
                <div data-mobile-list class="space-y-3">
                    @foreach ($p['top_items'] as $item)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words font-semibold text-slate-900">{{ $item['description'] }}</p>
                                    <p class="text-xs capitalize text-slate-500">{{ $item['category'] }} · {{ $item['unit'] }}</p>
                                </div>
                                <p class="shrink-0 text-sm font-bold tabular-nums text-indigo-800">{{ $naira($item['revenue']) }}</p>
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                <div><dt class="text-slate-500">Sold</dt><dd class="font-semibold tabular-nums">{{ $qty($item['quantity']) }}</dd></div>
                                <div><dt class="text-slate-500">Avg price</dt><dd class="font-semibold tabular-nums">{{ $naira($item['average_price']) }}</dd></div>
                                @if ($canViewProfit ?? false)
                                <div><dt class="text-slate-500">Margin</dt><dd class="font-semibold tabular-nums">{{ $item['cost'] === null ? '—' : $naira(bcsub($item['revenue'], $item['cost'], 2)) }}</dd></div>
                                @endif
                                <div><dt class="text-slate-500">Available</dt><dd class="font-semibold tabular-nums">{{ $item['available'] === null ? '—' : $qty($item['available']) }}</dd></div>
                            </dl>
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50"><tr class="text-xs font-semibold uppercase tracking-wide text-slate-500"><th class="px-3 py-3">Item</th><th class="px-3 py-3 text-right">Sold</th><th class="px-3 py-3 text-right">Revenue</th><th class="px-3 py-3 text-right">Avg price</th><th class="px-3 py-3 text-right">Margin</th><th class="px-3 py-3 text-right">Available</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 bg-white tabular-nums">
                            @foreach ($p['top_items'] as $item)
                                <tr><td class="px-3 py-3"><p class="font-medium text-slate-900">{{ $item['description'] }}</p><p class="text-xs capitalize text-slate-500">{{ $item['category'] }} · {{ $item['unit'] }}</p></td><td class="px-3 py-3 text-right">{{ $qty($item['quantity']) }}</td><td class="px-3 py-3 text-right">{{ $naira($item['revenue']) }}</td><td class="px-3 py-3 text-right">{{ $naira($item['average_price']) }}</td><td class="px-3 py-3 text-right">{{ $item['cost'] === null ? '—' : $naira(bcsub($item['revenue'], $item['cost'], 2)) }}</td><td class="px-3 py-3 text-right">{{ $item['available'] === null ? '—' : $qty($item['available']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- Recent activity --}}
    <div class="grid gap-5 sm:gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('cart', 'indigo', 'Recent sales') !!}
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['sales'] as $sale)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $sale['number'] }}</p><p class="text-xs text-slate-500">{{ $sale['customer'] }} · {{ $sale['at'] }}</p></div>
                        <p class="whitespace-nowrap text-sm font-bold tabular-nums text-indigo-900">{{ $naira($sale['amount']) }}</p>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-slate-500">No sales in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('card', 'emerald', 'Recent payments') !!}
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['payments'] as $payment)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $payment['number'] }}</p><p class="text-xs text-slate-500">{{ $label($payment['method']) }} · {{ $payment['at'] }}@if ($payment['tip'] !== '0.00') · tip {{ $naira($payment['tip']) }}@endif</p></div>
                        <p class="whitespace-nowrap text-sm font-bold tabular-nums text-emerald-800">{{ $naira($payment['amount']) }}</p>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-slate-500">No payments in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('receipt', 'rose', 'Recent expenses') !!}
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['expenses'] as $expense)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $expense['description'] }}</p><p class="text-xs text-slate-500">{{ $label($expense['category']) }} · {{ $expense['date'] }}</p></div>
                        <p class="whitespace-nowrap text-sm font-bold tabular-nums text-rose-800">{{ $naira($expense['amount']) }}</p>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-slate-500">No expenses in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('activity', 'sky', 'Recent stock movements') !!}
            <div class="divide-y divide-slate-100 px-4 sm:px-6">
                @forelse ($recent['movements'] as $movement)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="break-words font-medium text-slate-900">{{ $movement['item'] }}</p><p class="text-xs text-slate-500">{{ $movement['label'] }} · {{ $movement['at'] }}</p></div>
                        <p class="whitespace-nowrap text-sm font-bold tabular-nums {{ $movement['direction'] === 'in' ? 'text-emerald-800' : ($movement['direction'] === 'out' ? 'text-rose-800' : 'text-slate-700') }}">{{ $movement['direction'] === 'in' ? '+' : ($movement['direction'] === 'out' ? '−' : '') }}{{ $qty($movement['quantity']) }} <span class="text-xs font-normal">{{ $movement['unit'] }}</span></p>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-slate-500">No stock movements in this period.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>

<style>
    /* Mobile cards below md, tables from md up (same pattern as the sales page). */
    @media (min-width: 768px) {
        [data-mobile-list] { display: none !important; }
        [data-desktop-table] { display: block !important; }
    }
</style>
@include('stores.sales.partials.pdf-range', ['dialogId' => 'pdf-lock-dashboard', 'action' => route('stores.dashboard.pdf', $store), 'title' => 'Dashboard report PDF', 'showRange' => false, 'hidden' => ['from' => $from, 'to' => $to]])
@endsection