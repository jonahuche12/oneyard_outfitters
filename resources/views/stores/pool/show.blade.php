@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $date = fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y');
    $pct = fn ($v, $dp = 1) => number_format((float) $v * 100, $dp).'%';
    $holdLabels = [
        'stock_variance' => 'Stock has unexplained differences. Resolve them in stock accountability.',
        'remittance_overdue' => 'A remittance is overdue. The store must remit its closing balance.',
        'unclosed_days_in_cycle' => 'A day inside this cycle was never closed.',
        'no_eligible_staff' => 'No staff were assigned to this store during the cycle.',
        'inactive_staff' => 'A staff member earning a share is no longer active.',
    ];
    $c = $calculation;

    $reserveLabels = [
        'pool_reserve' => 'Pool reserve',
        'pool_excess' => 'Coordinator ceiling excess',
        'credit' => 'Credit',
        'spend' => 'Spend',
        'reversal' => 'Reversal',
    ];
    $spendReopen = old('form') === 'spend' && $errors->any();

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
        'coins'    => '<circle cx="9" cy="9" r="6"/><path d="M18.1 10.4a6 6 0 1 1-7.7 7.7"/><path d="M7 9h4"/>',
        'trend'    => '<path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
        'wallet'   => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'gauge'    => '<path d="m12 14 4-4"/><path d="M3.3 17a9 9 0 1 1 17.4 0"/>',
        'history'  => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'alert'    => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/>',
        'shield'   => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'undo'     => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'inbox'    => '<path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/>',
        'check'    => '<path d="m5 12 5 5 9-10"/>',
    ];
    $icon = fn (string $name, string $class = 'h-5 w-5') => '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';

    // Standard section header strip.
    $head = fn (string $ic, string $tone, string $title, ?string $desc = null) =>
        '<div class="flex items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6 '.$tones[$tone]['strip'].'">'
        .'<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 '.$tones[$tone]['chip'].'">'.$icon($ic).'</span>'
        .'<div class="min-w-0"><h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">'.e($title).'</h2>'
        .($desc ? '<p class="mt-0.5 text-xs text-slate-500 sm:text-sm">'.e($desc).'</p>' : '')
        .'</div></div>';

    $emptyState = 'flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-sm text-slate-500';
    $inputClass = 'mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and primary action --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                {!! $icon('back', 'h-4 w-4') !!}
                {{ $store->name }}
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            {!! $icon('coins', 'h-3.5 w-3.5') !!}
                            Pool
                        </span>
                        <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[10px] font-bold text-cyan-300 sm:text-xs">{{ $store->name }}</span>
                        <span class="rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-slate-200 sm:text-xs">Cycle {{ $cycle['cycle_number'] }}</span>
                    </div>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store finance pool</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                        Cycle {{ $cycle['cycle_number'] }}
                        @if($cycle['ready'])
                            &middot; {{ $date($cycle['from']) }} to {{ $date($cycle['to']) }}
                        @endif
                    </p>
                </div>

                @if($canFinalize && $cycle['ready'] && $holds === [])
                    <button type="button" data-open-pool-finalize
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3 text-xs font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:w-auto sm:text-sm">
                        {!! $icon('shield', 'h-5 w-5') !!}
                        Finalize pool
                    </button>
                @endif
            </div>
        </div>
    </section>

    @if(! $cycle['ready'])
        {{-- Cycle not complete --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('calendar', 'amber', 'Cycle '.$cycle['cycle_number'].' is not complete yet') !!}
            <div class="space-y-4 p-4 sm:p-6">
                @php
                    $closedSoFar = count($cycle['days']);
                    $progress = $cycle['size'] > 0 ? min(100, (int) round(($closedSoFar / $cycle['size']) * 100)) : 0;
                @endphp
                <p class="text-sm text-slate-600">
                    {{ $closedSoFar }} of {{ $cycle['size'] }} closed days so far. The pool can be calculated once {{ $cycle['size'] }} days have been closed.
                </p>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $cycle['size'] }}" aria-valuenow="{{ $closedSoFar }}" aria-label="Closed days in this cycle">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-emerald-600" style="width: {{ $progress }}%"></div>
                </div>

                @if($cycle['unclosed_in_span'] !== [])
                    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                        <span class="mt-0.5 shrink-0">{!! $icon('alert', 'h-5 w-5') !!}</span>
                        <span class="min-w-0 break-words">
                            These past days were never closed and will block the cycle:
                            {{ collect($cycle['unclosed_in_span'])->map($date)->implode(', ') }}.
                        </span>
                    </div>
                @endif
            </div>
        </section>
    @else
        {{-- Holds --}}
        @if($holds !== [])
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5" role="alert">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">{!! $icon('alert') !!}</span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-amber-900 sm:text-base">This pool cannot be finalized yet</h2>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-900">
                            @foreach($holds as $reason)
                                <li class="break-words">{{ $holdLabels[$reason] ?? ucfirst(str_replace('_', ' ', $reason)) }}</li>
                            @endforeach
                        </ul>
                        @if($c['unclosed_in_span'] !== [])
                            <p class="mt-2 break-words text-xs text-amber-800">Unclosed days: {{ collect($c['unclosed_in_span'])->map($date)->implode(', ') }}.</p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- Key figures --}}
        <section aria-label="Pool figures" class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4">
            @foreach([
                ['Net profit', $naira($c['net_profit']), 'Collected margin '.$naira($c['collected_margin']).' minus operating expenses '.$naira($c['operating_expenses']), 'indigo', 'trend'],
                ['Pool', $naira($c['pool_amount']), $naira($c['capped_amount']).' (5% of net profit, capped) × '.$pct($c['performance_factor']), 'emerald', 'coins'],
                ['Reserve', $naira($c['reserve_amount']), 'Held for the store', 'sky', 'wallet'],
                ['Staff portion', $naira($c['staff_amount']), 'Shared by points', 'violet', 'users'],
            ] as [$title, $value, $note, $tone, $ic])
                <article class="min-w-0 overflow-hidden rounded-xl border p-3 shadow-sm sm:p-4 {{ $tones[$tone]['card'] }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wide {{ $tones[$tone]['label'] }}">{{ $title }}</p>
                            <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight sm:text-2xl {{ $tones[$tone]['value'] }}">{{ $value }}</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ explode(' ring-', $tones[$tone]['chip'])[0] }}">{!! $icon($ic) !!}</span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">{{ $note }}</p>
                </article>
            @endforeach
        </section>

        {{-- Performance factor --}}
        @php
            $measures = [
                ['Active sales days', $c['components']['active_sales_days'].' of '.$c['components']['cycle_days'], '40%'],
                ['Collection ('.$naira($c['collections']).' of '.$naira($c['revenue']).')', $pct($c['collection_ratio']), '30%'],
                ['Remittances on time', $c['components']['on_time_remittance_days'].' of '.$c['components']['cycle_days'].' days', '20%'],
                ['Stock balanced', $c['components']['stock_balanced'] ? 'Yes' : $c['components']['stock_unexplained_items'].' item(s) unexplained', '10%'],
            ];
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-6 {{ $tones['violet']['strip'] }}">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $tones['violet']['chip'] }}">{!! $icon('gauge') !!}</span>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Performance factor: {{ $pct($c['performance_factor']) }}</h2>
                </div>
            </div>

            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div data-mobile-list class="space-y-3">
                    @foreach($measures as [$measure, $result, $weight])
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 break-words text-sm font-semibold text-slate-900">{{ $measure }}</p>
                                <span class="shrink-0 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-700 ring-1 ring-inset ring-violet-200">{{ $weight }}</span>
                            </div>
                            <p class="mt-2 text-sm font-semibold tabular-nums text-slate-700">{{ $result }}</p>
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Measure</th><th class="px-4 py-3">Result</th><th class="px-4 py-3 text-right">Weight</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($measures as [$measure, $result, $weight])
                                <tr><td class="px-4 py-3">{{ $measure }}</td><td class="px-4 py-3 tabular-nums">{{ $result }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $weight }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($c['uncosted_lines'])
                <div class="border-t border-slate-100 p-3 sm:px-5 sm:pb-5 sm:pt-0">
                    <div class="mt-0 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800 sm:mt-3">
                        <span class="mt-0.5 shrink-0">{!! $icon('info', 'h-4 w-4') !!}</span>
                        <p>{{ $c['uncosted_lines'] }} sale line(s) have no cost and are excluded from the margin.</p>
                    </div>
                </div>
            @endif
        </section>

        {{-- Staff allocation preview --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {!! $head('users', 'indigo', 'Staff allocation preview', 'Nothing is credited until the pool is finalized.') !!}
            <div class="p-3 sm:p-5">
                @if($allocation['shares'] === [])
                    <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('users', 'h-6 w-6') !!}</span>No staff shares for this cycle.</p>
                @else
                    {{-- Mobile cards --}}
                    <div data-mobile-list class="space-y-3">
                        @foreach($allocation['shares'] as $share)
                            <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="break-words font-semibold text-slate-900">
                                            {{ $names[$share['user_id']] ?? 'User #'.$share['user_id'] }}
                                            @unless($share['is_active'])
                                                <span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-200">Inactive</span>
                                            @endunless
                                        </p>
                                        <p class="text-xs text-slate-500">{{ ucfirst($share['role']) }}</p>
                                    </div>
                                    <p class="shrink-0 text-sm font-bold tabular-nums text-indigo-800">{{ $naira($share['amount']) }}</p>
                                </div>
                                <p class="mt-2 text-xs text-slate-500">Points <span class="font-semibold tabular-nums text-slate-900">{{ $share['points'] }}</span></p>
                            </article>
                        @endforeach
                    </div>

                    {{-- Desktop table --}}
                    <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr><th class="px-4 py-3">Staff</th><th class="px-4 py-3">Role</th><th class="px-4 py-3 text-right">Points</th><th class="px-4 py-3 text-right">Amount</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($allocation['shares'] as $share)
                                    <tr>
                                        <td class="px-4 py-3">
                                            {{ $names[$share['user_id']] ?? 'User #'.$share['user_id'] }}
                                            @unless($share['is_active'])
                                                <span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-200">Inactive</span>
                                            @endunless
                                        </td>
                                        <td class="px-4 py-3">{{ ucfirst($share['role']) }}</td>
                                        <td class="px-4 py-3 text-right tabular-nums">{{ $share['points'] }}</td>
                                        <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $naira($share['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(bccomp($allocation['unallocated_to_reserve'], '0', 2) > 0)
                        <div class="mt-3 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                            <span class="mt-0.5 shrink-0 text-slate-400">{!! $icon('info', 'h-4 w-4') !!}</span>
                            <p>{{ $naira($allocation['unallocated_to_reserve']) }} exceeds the coordinator ceiling and goes to the reserve.</p>
                        </div>
                    @endif
                @endif
            </div>
        </section>
    @endif

    {{-- Finalized pools --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {!! $head('history', 'slate', 'Finalized pools') !!}
        <div class="p-3 sm:p-5">
            @if($history->isEmpty())
                <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('inbox', 'h-6 w-6') !!}</span>No pool has been finalized for this store yet.</p>
            @else
                {{-- Mobile cards --}}
                <div data-mobile-list class="space-y-3">
                    @foreach($history as $pool)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">Cycle #{{ $pool->cycle?->cycle_number }}</p>
                                    <p class="text-xs text-slate-500">@if($pool->cycle){{ $date($pool->cycle->start_date) }} to {{ $date($pool->cycle->end_date) }}@endif</p>
                                </div>
                                <span class="shrink-0 text-[11px] font-semibold text-slate-500">{{ $pool->finalized_at?->format('d M Y') }}</span>
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-slate-50 p-2.5 text-xs">
                                <div><dt class="text-slate-500">Pool</dt><dd class="break-words text-sm font-bold tabular-nums text-emerald-800">{{ $naira($pool->pool_amount) }}</dd></div>
                                <div><dt class="text-slate-500">Reserve</dt><dd class="break-words text-sm font-bold tabular-nums text-sky-800">{{ $naira($pool->reserve_amount) }}</dd></div>
                            </dl>
                            @if($pool->finalizedBy)
                                <p class="mt-2 text-xs text-slate-500">Finalized by {{ $pool->finalizedBy->name }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Cycle</th><th class="px-4 py-3">Period</th><th class="px-4 py-3 text-right">Pool</th><th class="px-4 py-3 text-right">Reserve</th><th class="px-4 py-3">Finalized</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($history as $pool)
                                <tr>
                                    <td class="px-4 py-3">#{{ $pool->cycle?->cycle_number }}</td>
                                    <td class="px-4 py-3">@if($pool->cycle){{ $date($pool->cycle->start_date) }} to {{ $date($pool->cycle->end_date) }}@endif</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $naira($pool->pool_amount) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $naira($pool->reserve_amount) }}</td>
                                    <td class="px-4 py-3">{{ $pool->finalized_at?->format('d M Y') }}@if($pool->finalizedBy) by {{ $pool->finalizedBy->name }}@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- Reserve --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 {{ $tones['sky']['strip'] }}">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $tones['sky']['chip'] }}">{!! $icon('wallet') !!}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Reserve</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Balance is the sum of all entries below.</p>
                </div>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
                <p class="break-words text-xl font-bold tabular-nums tracking-tight text-sky-950 sm:text-2xl">{{ $naira($reserveBalance) }}</p>
                @if($canSpend)
                    <button type="button" data-open-dialog="store-pool-spend-dialog" class="oy-btn oy-btn-primary w-full justify-center gap-2 sm:w-auto">
                        {!! $icon('plus', 'h-4 w-4') !!}
                        Record spend
                    </button>
                @endif
            </div>
        </div>

        <div class="p-3 sm:p-5">
            @if($reserveEntries->isEmpty())
                <p class="{{ $emptyState }}"><span class="text-slate-400">{!! $icon('wallet', 'h-6 w-6') !!}</span>No reserve entries yet.</p>
            @else
                {{-- Mobile cards --}}
                <div data-mobile-list class="space-y-3">
                    @foreach($reserveEntries as $entry)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $reserveLabels[$entry->type] ?? $entry->type }}@if($entry->reverses_entry_id) <span class="text-xs font-normal text-slate-500">(of #{{ $entry->reverses_entry_id }})</span>@endif</p>
                                    <p class="text-xs text-slate-500">{{ $entry->created_at?->format('d M Y H:i') }}</p>
                                </div>
                                <p class="shrink-0 text-sm font-bold tabular-nums {{ (float) $entry->amount < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $entry->amount < 0 ? '-' : '+' }}{{ $naira(abs((float) $entry->amount)) }}</p>
                            </div>
                            @if($entry->reason)
                                <p class="mt-2 break-words rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $entry->reason }}</p>
                            @endif
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-slate-500">@if($entry->creator)By {{ $entry->creator->name }}@endif</p>
                                @if($canReverse && $entry->type === 'spend')
                                    @if(in_array($entry->id, $reversedIds, true))
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{!! $icon('check', 'h-3.5 w-3.5') !!}Reversed</span>
                                    @else
                                        <button type="button"
                                                data-open-reverse
                                                data-action="{{ route('stores.pool.reserve.reverse', [$store, $entry]) }}"
                                                data-amount="{{ $naira(abs((float) $entry->amount)) }}"
                                                class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-200">
                                            {!! $icon('undo', 'h-4 w-4') !!}
                                            Reverse
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Desktop table --}}
                <div data-desktop-table class="hidden overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Type</th><th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">By</th><th class="px-4 py-3"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($reserveEntries as $entry)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $entry->created_at?->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ $reserveLabels[$entry->type] ?? $entry->type }}@if($entry->reverses_entry_id) <span class="text-xs text-slate-500">(of #{{ $entry->reverses_entry_id }})</span>@endif</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ (float) $entry->amount < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $entry->amount < 0 ? '-' : '+' }}{{ $naira(abs((float) $entry->amount)) }}</td>
                                    <td class="px-4 py-3">{{ $entry->reason }}</td>
                                    <td class="px-4 py-3">{{ $entry->creator?->name }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if($canReverse && $entry->type === 'spend')
                                            @if(in_array($entry->id, $reversedIds, true))
                                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{!! $icon('check', 'h-3.5 w-3.5') !!}Reversed</span>
                                            @else
                                                <button type="button"
                                                        data-open-reverse
                                                        data-action="{{ route('stores.pool.reserve.reverse', [$store, $entry]) }}"
                                                        data-amount="{{ $naira(abs((float) $entry->amount)) }}"
                                                        class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-200">
                                                    {!! $icon('undo', 'h-3.5 w-3.5') !!}
                                                    Reverse
                                                </button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- Record spend dialog --}}
    @if($canSpend)
        <dialog id="store-pool-spend-dialog"
                @if($spendReopen) data-reopen @endif
                aria-labelledby="store-pool-spend-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('stores.pool.reserve.spend', $store) }}" data-submit-spinner>
                @csrf
                <input type="hidden" name="form" value="spend">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 {{ $tones['sky']['strip'] }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $tones['sky']['chip'] }}">{!! $icon('wallet') !!}</span>
                    <h2 id="store-pool-spend-title" class="text-base font-bold tracking-tight">Record reserve spend</h2>
                </div>
                <div class="space-y-4 p-5">
                    <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                        <span class="mt-0.5 shrink-0 text-slate-400">{!! $icon('info', 'h-4 w-4') !!}</span>
                        <p>Available: <span class="font-semibold tabular-nums text-slate-900">{{ $naira($reserveBalance) }}</span>. A spend cannot be edited; mistakes are corrected by reversing it.</p>
                    </div>
                    <label class="block text-sm font-semibold text-indigo-800">Amount (NGN)
                        <input type="text" name="amount" inputmode="decimal" required value="{{ $spendReopen ? old('amount') : '' }}"
                               class="{{ $inputClass }}">
                    </label>
                    <label class="block text-sm font-semibold text-indigo-800">Reason (10 to 500 characters)
                        <textarea name="reason" rows="3" required maxlength="500"
                                  class="{{ $inputClass }}">{{ $spendReopen ? old('reason') : '' }}</textarea>
                    </label>
                    @if($spendReopen)
                        <div class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
                            <span class="mt-0.5 shrink-0">{!! $icon('alert', 'h-4 w-4') !!}</span>
                            <p class="min-w-0 break-words">{{ $errors->first('amount') ?: ($errors->first('reason') ?: $errors->first()) }}</p>
                        </div>
                    @endif
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Recording..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record spend</button>
                </div>
            </form>
        </dialog>
    @endif

    {{-- Reverse spend dialog --}}
    @if($canReverse)
        <dialog id="store-pool-reverse-dialog"
                aria-labelledby="store-pool-reverse-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="#" data-reverse-form data-submit-spinner>
                @csrf
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 {{ $tones['rose']['strip'] }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $tones['rose']['chip'] }}">{!! $icon('undo') !!}</span>
                    <h2 id="store-pool-reverse-title" class="text-base font-bold tracking-tight">Reverse this spend?</h2>
                </div>
                <div class="space-y-4 p-5">
                    <p class="text-sm text-slate-600">This returns <span data-reverse-amount class="font-semibold"></span> to the reserve. It can only be done once.</p>
                    <label class="block text-sm font-semibold text-indigo-800">Reason (10 to 500 characters)
                        <textarea name="reason" rows="3" required maxlength="500"
                                  class="{{ $inputClass }}"></textarea>
                    </label>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Reversing..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Reverse spend</button>
                </div>
            </form>
        </dialog>
    @endif

    {{-- Finalize dialog --}}
    @if($canFinalize && $cycle['ready'] && $holds === [])
        <dialog id="store-pool-finalize-dialog"
                aria-labelledby="store-pool-finalize-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('stores.pool.finalize', $store) }}" data-submit-spinner>
                @csrf
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 {{ $tones['emerald']['strip'] }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $tones['emerald']['chip'] }}">{!! $icon('shield') !!}</span>
                    <h2 id="store-pool-finalize-title" class="text-base font-bold tracking-tight">Finalize cycle {{ $cycle['cycle_number'] }}?</h2>
                </div>
                <div class="space-y-4 p-5">
                    <p class="text-sm text-slate-600">
                        This credits {{ $naira($c['staff_amount']) }} to staff wallets and records {{ $naira($c['reserve_amount']) }} in the store reserve.
                        It cannot be undone; corrections are made through wallet adjustments.
                    </p>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-pool-finalize class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Finalizing..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Finalize pool</button>
                </div>
            </form>
        </dialog>
    @endif
</div>

<style>
    /* Mobile cards below md, tables from md up (same pattern as the sales and dashboard pages). */
    @media (min-width: 768px) {
        [data-mobile-list] { display: none !important; }
        [data-desktop-table] { display: block !important; }
    }
</style>
@endsection