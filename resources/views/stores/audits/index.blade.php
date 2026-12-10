@extends('layouts.app')

@section('content')
@php
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $reasonLabel = [
        'interval' => 'Every '.$intervalDays.' days',
        'half_life' => 'Half sold',
        'after_failure' => 'Re-audit after fail',
    ];

    $pill = 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset';

    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:outline-none focus:ring-1 sm:text-sm';
    $inputOk   = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr  = 'border-red-300 focus:border-red-500 focus:ring-red-500';

    // Reopen the dialog for the item whose submission failed validation.
    $reopen = null;
    if ($canRecord && $errors->any() && old('_dialog') === 'audit') {
        $reopen = collect($queue)->firstWhere('id', (int) old('_audit_item'));
    }
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                {{ $store->name }}
            </a>

            <div class="mt-3 flex items-start gap-3 sm:mt-4 sm:gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-cyan-300">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">Stock audits</span>
                        <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[11px] font-bold text-cyan-300 sm:text-xs">{{ $store->name }}</span>
                    </div>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Stock audits</h1>
                </div>
            </div>

            <p class="mt-4 rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-xs leading-relaxed text-slate-300 sm:text-sm">
                Each item is counted every {{ $intervalDays }} days, when half of it has sold, and again after a failed audit.
                A count more than {{ $qty($tolerance) }} short of the records fails.
                @if($canRecord) Counts are blind: you are not shown the expected quantity. @endif
            </p>
        </div>
    </section>

    {{-- Key figures --}}
    <section aria-label="Audit figures" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <article class="min-w-0 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Due now</p>
                    <p class="mt-2 text-xl font-bold tabular-nums tracking-tight text-amber-950 sm:text-2xl">{{ $summary['due'] }}</p>
                </div>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Overdue</p>
                    <p class="mt-2 text-xl font-bold tabular-nums tracking-tight text-rose-950 sm:text-2xl">{{ $summary['overdue'] }}</p>
                </div>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Passed, last 30 days</p>
                    <p class="mt-2 text-xl font-bold tabular-nums tracking-tight text-emerald-950 sm:text-2xl">{{ $summary['passed'] }}</p>
                </div>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Failed, last 30 days</p>
                    <p class="mt-2 text-xl font-bold tabular-nums tracking-tight text-rose-950 sm:text-2xl">{{ $summary['failed'] }}</p>
                </div>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </span>
            </div>
        </article>
    </section>

    {{-- Audit queue --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Audit queue</h2>
            </div>
            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold tabular-nums text-slate-600">{{ count($queue) }}</span>
        </div>

        @if(count($queue) === 0)
            <div class="p-3 sm:p-5">
                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700">This store holds no stock to audit.</p>
                </div>
            </div>
        @else
            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($queuePage as $row)
                        <article class="overflow-hidden rounded-xl border bg-white p-3 shadow-sm {{ $row['due'] && $row['overdue'] ? 'border-rose-200 border-l-4 border-l-rose-500' : 'border-slate-200' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-bold text-slate-900">{{ $row['description'] }}</p>
                                    @if($row['category'])<p class="mt-0.5 break-words text-xs text-slate-500">{{ $row['category'] }}</p>@endif
                                </div>
                                <span class="{{ $pill }} shrink-0 bg-slate-100 text-slate-700 ring-slate-200">{{ \Illuminate\Support\Str::headline($row['unit']) }}</span>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @if($row['due'])
                                    @foreach($row['reasons'] as $reason)
                                        <span class="{{ $pill }} bg-amber-50 text-amber-800 ring-amber-200">{{ $reasonLabel[$reason] ?? $reason }}</span>
                                    @endforeach
                                    @if($row['overdue'])
                                        <span class="{{ $pill }} bg-rose-50 text-rose-800 ring-rose-200">Overdue</span>
                                    @endif
                                @elseif($row['due_on'])
                                    <span class="{{ $pill }} bg-slate-100 text-slate-700 ring-slate-200">Not due</span>
                                @else
                                    <span class="{{ $pill }} bg-slate-100 text-slate-600 ring-slate-200">Nothing to count</span>
                                @endif
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Last audit</p>
                                    <p class="mt-1 text-sm font-bold text-slate-900">
                                        @if($row['last_audit_date'])
                                            {{ \Carbon\Carbon::parse($row['last_audit_date'])->format('j M Y') }}
                                            <span class="block text-xs font-semibold {{ $row['last_result'] === 'pass' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $row['last_result'] === 'pass' ? 'Passed' : 'Failed' }}</span>
                                        @else
                                            <span class="font-semibold text-slate-400">Never</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="rounded-lg border border-blue-100 bg-blue-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Due on</p>
                                    <p class="mt-1 text-sm font-bold text-blue-900">{{ $row['due_on'] ? \Carbon\Carbon::parse($row['due_on'])->format('j M Y') : '—' }}</p>
                                </div>
                            </div>

                            @if($canRecord && $row['due'])
                                <div class="mt-3 border-t border-slate-100 pt-3">
                                    <button type="button" data-audit-open
                                            data-action="{{ route('stores.audits.store', [$store, $row['id']]) }}"
                                            data-item="{{ $row['id'] }}"
                                            data-name="{{ $row['description'] }}"
                                            data-unit="{{ $row['unit'] }}"
                                            class="oy-btn oy-btn-primary min-h-10 w-full justify-center gap-1.5">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>Record audit
                                    </button>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Item</th>
                                <th scope="col" class="px-4 py-3">Unit</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Last audit</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Due on</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($queuePage as $row)
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $row['description'] }}</p>
                                        @if($row['category'])<p class="text-xs text-slate-500">{{ $row['category'] }}</p>@endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ \Illuminate\Support\Str::headline($row['unit']) }}</td>
                                    <td class="px-4 py-3">
                                        @if($row['due'])
                                            <div class="flex flex-wrap gap-1">
                                                @foreach($row['reasons'] as $reason)
                                                    <span class="{{ $pill }} bg-amber-50 text-amber-800 ring-amber-200">{{ $reasonLabel[$reason] ?? $reason }}</span>
                                                @endforeach
                                                @if($row['overdue'])
                                                    <span class="{{ $pill }} bg-rose-50 text-rose-800 ring-rose-200">Overdue</span>
                                                @endif
                                            </div>
                                        @elseif($row['due_on'])
                                            <span class="{{ $pill }} bg-slate-100 text-slate-700 ring-slate-200">Not due</span>
                                        @else
                                            <span class="{{ $pill }} bg-slate-100 text-slate-600 ring-slate-200">Nothing to count</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                        @if($row['last_audit_date'])
                                            {{ \Carbon\Carbon::parse($row['last_audit_date'])->format('j M Y') }}
                                            <span class="ml-1 text-xs font-semibold {{ $row['last_result'] === 'pass' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $row['last_result'] === 'pass' ? 'Passed' : 'Failed' }}</span>
                                        @else
                                            <span class="text-slate-400">Never</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row['due_on'] ? \Carbon\Carbon::parse($row['due_on'])->format('j M Y') : '—' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if($canRecord && $row['due'])
                                            <button type="button" data-audit-open
                                                    data-action="{{ route('stores.audits.store', [$store, $row['id']]) }}"
                                                    data-item="{{ $row['id'] }}"
                                                    data-name="{{ $row['description'] }}"
                                                    data-unit="{{ $row['unit'] }}"
                                                    class="oy-btn oy-btn-primary min-h-10 gap-1.5">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>Record audit
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($queuePage->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $queuePage->links() }}</div>
            @endif
        @endif
    </section>

    {{-- History --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
            </span>
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Audit history</h2>
        </div>

        @if($history->isEmpty())
            <div class="p-3 sm:p-5">
                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700">No audits recorded yet.</p>
                </div>
            </div>
        @else
            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($history as $audit)
                        @php
                            $hide = in_array((int) $audit->stock_item_id, $blindItems, true);
                            $isSurplus = (! $hide && $audit->isSurplus());
                            $isShort = (! $hide && $audit->shortage() !== '0.000');
                        @endphp
                        <article class="overflow-hidden rounded-xl border bg-white p-3 shadow-sm {{ $audit->passed() ? 'border-slate-200' : 'border-rose-200 border-l-4 border-l-rose-500' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-bold text-slate-900">{{ $audit->item?->description }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $audit->business_date->format('j M Y') }}</p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    @if($audit->passed())
                                        <span class="{{ $pill }} bg-emerald-50 text-emerald-700 ring-emerald-200">Passed</span>
                                        @if($isSurplus)<span class="{{ $pill }} bg-indigo-50 text-indigo-700 ring-indigo-200">Surplus</span>@endif
                                    @else
                                        <span class="{{ $pill }} bg-rose-50 text-rose-700 ring-rose-200">Failed</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-2">
                                <div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Expected</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-slate-900">@if($hide) Hidden @else {{ $qty($audit->expected_quantity) }} <span class="text-xs font-medium text-slate-500">{{ $audit->item?->unit }}</span> @endif</p>
                                </div>
                                <div class="min-w-0 rounded-lg border border-blue-100 bg-blue-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Counted</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-blue-900">{{ $qty($audit->counted_quantity) }}</p>
                                </div>
                                <div class="min-w-0 rounded-lg border p-2.5 {{ $isSurplus ? 'border-indigo-100 bg-indigo-50/70' : ($isShort ? 'border-rose-100 bg-rose-50/70' : 'border-slate-200 bg-slate-50/70') }}">
                                    <p class="text-[11px] font-bold uppercase tracking-wide {{ $isSurplus ? 'text-indigo-700' : ($isShort ? 'text-rose-700' : 'text-slate-600') }}">Difference</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums {{ $isSurplus ? 'text-indigo-700' : ($isShort ? 'text-rose-700' : 'text-slate-700') }}">@if($hide) Hidden @else {{ bccomp((string) $audit->variance, '0', 3) === 1 ? '+' : '' }}{{ $qty($audit->variance) ?: '0' }} @endif</p>
                                </div>
                            </div>

                            @if($audit->note)
                                <p class="mt-3 break-words rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $audit->note }}</p>
                            @endif

                            @if($audit->isRedo())
                                <p class="mt-3 break-words rounded-lg bg-indigo-50 px-3 py-2 text-xs text-indigo-900"><span class="font-semibold">Redo of an earlier audit.</span> {{ $audit->redo_reason }}</p>
                            @endif
                            @if($audit->redone)
                                <p class="mt-3 rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600">Superseded by a redo.</p>
                            @endif
                            @if($canRedo && ! $audit->redone && $audit->withinRedoWindow())
                                <div class="mt-3 border-t border-slate-100 pt-3">
                                    <button type="button" data-redo-open
                                            data-action="{{ route('stores.audits.redo', [$store, $audit]) }}"
                                            data-audit="{{ $audit->id }}"
                                            data-name="{{ $audit->item?->description }}"
                                            data-unit="{{ $audit->item?->unit }}"
                                            class="oy-btn oy-btn-secondary min-h-10 w-full justify-center gap-1.5">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>Redo audit
                                    </button>
                                    <p class="mt-1.5 text-center text-[11px] text-slate-500">Open until {{ $audit->redoWindowEndsAt()->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M, g:i a') }}</p>
                                </div>
                            @endif
                            <div class="mt-3 flex items-start justify-between gap-3 border-t border-slate-100 pt-3 text-xs">
                                <span class="text-slate-500">Audited by</span>
                                <span class="min-w-0 break-words text-right font-medium text-slate-800">{{ $audit->auditor?->name }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Date</th>
                                <th scope="col" class="px-4 py-3">Item</th>
                                <th scope="col" class="px-4 py-3 text-right">Expected</th>
                                <th scope="col" class="px-4 py-3 text-right">Counted</th>
                                <th scope="col" class="px-4 py-3 text-right">Difference</th>
                                <th scope="col" class="px-4 py-3">Result</th>
                                <th scope="col" class="px-4 py-3">Audited by</th>
                                <th scope="col" class="px-4 py-3 text-right">Redo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($history as $audit)
                                @php
                                    $hide = in_array((int) $audit->stock_item_id, $blindItems, true);
                                    $isSurplus = (! $hide && $audit->isSurplus());
                                    $isShort = (! $hide && $audit->shortage() !== '0.000');
                                @endphp
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $audit->business_date->format('j M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $audit->item?->description }}</p>
                                        @if($audit->note)<p class="mt-1 max-w-xs break-words text-xs text-slate-600">{{ $audit->note }}</p>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">@if($hide) Hidden @else {{ $qty($audit->expected_quantity) }} {{ $audit->item?->unit }} @endif</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">{{ $qty($audit->counted_quantity) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $isSurplus ? 'text-indigo-700' : ($isShort ? 'text-rose-700' : 'text-slate-700') }}">
                                        @if($hide) Hidden @else {{ bccomp((string) $audit->variance, '0', 3) === 1 ? '+' : '' }}{{ $qty($audit->variance) ?: '0' }} @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($audit->passed())
                                            <span class="{{ $pill }} bg-emerald-50 text-emerald-700 ring-emerald-200">Passed</span>
                                            @if($isSurplus)<span class="{{ $pill }} ml-1 bg-indigo-50 text-indigo-700 ring-indigo-200">Surplus</span>@endif
                                        @else
                                            <span class="{{ $pill }} bg-rose-50 text-rose-700 ring-rose-200">Failed</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ $audit->auditor?->name }}</td>
                                    <td class="px-4 py-3 text-right text-xs">
                                        @if($audit->redone)
                                            <span class="{{ $pill }} bg-slate-100 text-slate-600 ring-slate-200">Superseded</span>
                                        @endif
                                        @if($audit->isRedo())
                                            <span class="{{ $pill }} bg-indigo-50 text-indigo-700 ring-indigo-200">Redo</span>
                                            <p class="mt-1 ml-auto max-w-[12rem] break-words text-left text-slate-600">{{ $audit->redo_reason }}</p>
                                        @endif
                                        @if($canRedo && ! $audit->redone && $audit->withinRedoWindow())
                                            <button type="button" data-redo-open
                                                    data-action="{{ route('stores.audits.redo', [$store, $audit]) }}"
                                                    data-audit="{{ $audit->id }}"
                                                    data-name="{{ $audit->item?->description }}"
                                                    data-unit="{{ $audit->item?->unit }}"
                                                    class="oy-btn oy-btn-secondary min-h-10 gap-1.5">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>Redo audit
                                            </button>
                                            <p class="mt-1 text-[11px] text-slate-500">Open until {{ $audit->redoWindowEndsAt()->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M, g:i a') }}</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $history->links() }}</div>
        @endif
    </section>

    {{-- Blind-count dialog: item name and unit only; the expected quantity is never rendered. --}}
    @if($canRecord)
        <dialog id="audit-dialog" @if($reopen) data-reopen-audit @endif
                aria-labelledby="audit-dialog-title"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form id="audit-form" method="POST"
                  action="{{ $reopen ? route('stores.audits.store', [$store, $reopen['id']]) : '#' }}"
                  data-submit-spinner data-loading-text="Recording…">
                @csrf
                <input type="hidden" name="_dialog" value="audit">
                <input type="hidden" name="_audit_item" id="audit-item-id" value="{{ $reopen['id'] ?? '' }}">

                <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="audit-dialog-title" class="text-base font-bold tracking-tight text-slate-900">Record audit</h3>
                        <p id="audit-item-name" class="mt-0.5 break-words text-sm font-semibold text-indigo-900">{{ $reopen['description'] ?? '' }}</p>
                    </div>
                </div>

                <div class="space-y-4 p-4 sm:p-5">
                    <div class="flex items-start gap-2 rounded-xl border border-indigo-100 bg-indigo-50/60 px-3 py-2.5 text-xs leading-5 text-slate-700">
                        <span class="mt-0.5 shrink-0 text-indigo-500">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
                        </span>
                        <p class="min-w-0">Count what is physically available and enter it below. The expected quantity is deliberately not shown.</p>
                    </div>

                    <div>
                        <label for="audit-counted" class="block text-sm font-semibold text-slate-800">
                            Quantity counted (<span class="js-audit-unit">{{ $reopen['unit'] ?? 'unit' }}</span>)
                        </label>
                        <input id="audit-counted" name="counted_quantity" type="text" inputmode="decimal" autocomplete="off" required
                               value="{{ $reopen ? old('counted_quantity') : '' }}"
                               class="mt-1.5 tabular-nums {{ $inputBase }} {{ $reopen && $errors->has('counted_quantity') ? $inputErr : $inputOk }}">
                        @if($reopen)@error('counted_quantity')<p data-audit-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        @if($reopen)@error('item')<p data-audit-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>

                    <div>
                        <label for="audit-note" class="block text-sm font-semibold text-slate-800">Note <span class="font-normal text-slate-500">(required if the count is more than {{ $qty($tolerance) }} short)</span></label>
                        <textarea id="audit-note" name="note" rows="3" maxlength="1000"
                                  class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('note') ? $inputErr : $inputOk }}">{{ $reopen ? old('note') : '' }}</textarea>
                        @if($reopen)@error('note')<p data-audit-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-5">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record audit</button>
                </div>
            </form>
        </dialog>
    @endif

    @if($canRedo)
        <dialog id="redo-dialog" @if($reopenRedo) data-reopen-redo @endif
                aria-labelledby="redo-dialog-title"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form id="redo-form" method="POST"
                  action="{{ $reopenRedo ? route('stores.audits.redo', [$store, $reopenRedo]) : '#' }}"
                  data-submit-spinner data-loading-text="Recording…">
                @csrf
                <input type="hidden" name="_dialog" value="redo">
                <input type="hidden" name="_redo_audit" id="redo-audit-id" value="{{ $reopenRedo->id ?? '' }}">

                <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-indigo-50 px-4 py-4 sm:px-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="redo-dialog-title" class="text-base font-bold tracking-tight text-slate-900">Redo audit</h3>
                        <p id="redo-item-name" class="mt-0.5 break-words text-sm font-semibold text-indigo-900">{{ $reopenRedo?->item?->description ?? '' }}</p>
                    </div>
                </div>

                <div class="space-y-4 p-4 sm:p-5">
                    <div class="flex items-start gap-2 rounded-xl border border-indigo-100 bg-indigo-50/60 px-3 py-2.5 text-xs leading-5 text-slate-700">
                        <span class="mt-0.5 shrink-0 text-indigo-500">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
                        </span>
                        <p class="min-w-0">Count what is physically available now and enter it below. The expected quantity is not shown. The earlier audit stays in the history as superseded.</p>
                    </div>

                    @if($reopenRedo)@error('audit')<p data-redo-error class="rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">{{ $message }}</p>@enderror @endif

                    <div>
                        <label for="redo-counted" class="block text-sm font-semibold text-slate-800">
                            Quantity counted (<span class="js-redo-unit">{{ $reopenRedo?->item?->unit ?? 'unit' }}</span>)
                        </label>
                        <input id="redo-counted" name="counted_quantity" type="text" inputmode="decimal" autocomplete="off" required
                               value="{{ $reopenRedo ? old('counted_quantity') : '' }}"
                               class="mt-1.5 tabular-nums {{ $inputBase }} {{ $reopenRedo && $errors->has('counted_quantity') ? $inputErr : $inputOk }}">
                        @if($reopenRedo)@error('counted_quantity')<p data-redo-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>

                    <div>
                        <label for="redo-reason" class="block text-sm font-semibold text-slate-800">Why is this audit being redone? <span class="font-normal text-slate-500">(at least 10 characters)</span></label>
                        <textarea id="redo-reason" name="redo_reason" rows="2" maxlength="500" required
                                  class="mt-1.5 {{ $inputBase }} {{ $reopenRedo && $errors->has('redo_reason') ? $inputErr : $inputOk }}">{{ $reopenRedo ? old('redo_reason') : '' }}</textarea>
                        @if($reopenRedo)@error('redo_reason')<p data-redo-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>

                    <div>
                        <label for="redo-note" class="block text-sm font-semibold text-slate-800">Note <span class="font-normal text-slate-500">(required if the count is more than {{ $qty($tolerance) }} short)</span></label>
                        <textarea id="redo-note" name="note" rows="2" maxlength="1000"
                                  class="mt-1.5 {{ $inputBase }} {{ $reopenRedo && $errors->has('note') ? $inputErr : $inputOk }}">{{ $reopenRedo ? old('note') : '' }}</textarea>
                        @if($reopenRedo)@error('note')<p data-redo-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-5">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record redo</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
@endsection