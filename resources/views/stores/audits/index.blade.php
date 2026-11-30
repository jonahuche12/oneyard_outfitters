@extends('layouts.app')

@section('content')
@php
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $reasonLabel = [
        'interval' => 'Every '.$intervalDays.' days',
        'half_life' => 'Half sold',
        'after_failure' => 'Re-audit after fail',
    ];

    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-1';
    $inputOk   = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr  = 'border-red-300 focus:border-red-500 focus:ring-red-500';

    // Reopen the dialog for the item whose submission failed validation.
    $reopen = null;
    if ($canRecord && $errors->any() && old('_dialog') === 'audit') {
        $reopen = collect($queue)->firstWhere('id', (int) old('_audit_item'));
    }
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                {{ $store->name }}
            </a>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Stock audits</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                Each item is counted every {{ $intervalDays }} days, when half of it has sold, and again after a failed audit.
                A count more than {{ $qty($tolerance) }} short of the records fails.
                @if($canRecord) Counts are blind: you are not shown the expected quantity. @endif
            </p>
        </div>
    </section>

    <section aria-label="Audit figures" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <article class="min-w-0 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Due now</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-amber-950 sm:text-2xl">{{ $summary['due'] }}</p>
        </article>
        <article class="min-w-0 rounded-xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Overdue</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-rose-950 sm:text-2xl">{{ $summary['overdue'] }}</p>
        </article>
        <article class="min-w-0 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Passed, last 30 days</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-emerald-950 sm:text-2xl">{{ $summary['passed'] }}</p>
        </article>
        <article class="min-w-0 rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Failed, last 30 days</p>
            <p class="mt-2 text-xl font-bold tabular-nums text-slate-900 sm:text-2xl">{{ $summary['failed'] }}</p>
        </article>
    </section>

    {{-- Audit queue --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Audit queue</h2>
        </div>

        @if(count($queue) === 0)
            <p class="px-4 py-8 text-center text-sm font-semibold text-slate-600">This store holds no stock to audit.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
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
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $row['description'] }}</p>
                                    @if($row['category'])<p class="text-xs text-slate-500">{{ $row['category'] }}</p>@endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ \Illuminate\Support\Str::headline($row['unit']) }}</td>
                                <td class="px-4 py-3">
                                    @if($row['due'])
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($row['reasons'] as $reason)
                                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">{{ $reasonLabel[$reason] ?? $reason }}</span>
                                            @endforeach
                                            @if($row['overdue'])
                                                <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800 ring-1 ring-inset ring-rose-200">Overdue</span>
                                            @endif
                                        </div>
                                    @elseif($row['due_on'])
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">Not due</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">Nothing to count</span>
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
                                                class="oy-btn oy-btn-primary min-h-10">Record audit</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($queuePage->hasPages())
                <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $queuePage->links() }}</div>
            @endif
        @endif
    </section>

    {{-- History --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Audit history</h2>
        </div>

        @if($history->isEmpty())
            <p class="px-4 py-8 text-center text-sm font-semibold text-slate-600">No audits recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Date</th>
                            <th scope="col" class="px-4 py-3">Item</th>
                            <th scope="col" class="px-4 py-3 text-right">Expected</th>
                            <th scope="col" class="px-4 py-3 text-right">Counted</th>
                            <th scope="col" class="px-4 py-3 text-right">Difference</th>
                            <th scope="col" class="px-4 py-3">Result</th>
                            <th scope="col" class="px-4 py-3">Audited by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($history as $audit)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $audit->business_date->format('j M Y') }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $audit->item?->description }}</p>
                                    @if($audit->note)<p class="mt-1 max-w-xs break-words text-xs text-slate-600">{{ $audit->note }}</p>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">{{ $qty($audit->expected_quantity) }} {{ $audit->item?->unit }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">{{ $qty($audit->counted_quantity) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $audit->isSurplus() ? 'text-indigo-700' : ($audit->shortage() !== '0.000' ? 'text-rose-700' : 'text-slate-700') }}">
                                    {{ bccomp((string) $audit->variance, '0', 3) === 1 ? '+' : '' }}{{ $qty($audit->variance) ?: '0' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($audit->passed())
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Passed</span>
                                        @if($audit->isSurplus())<span class="ml-1 inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">Surplus</span>@endif
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200">Failed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $audit->auditor?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $history->links() }}</div>
        @endif
    </section>

    {{-- Blind-count dialog: item name and unit only; the expected quantity is never rendered. --}}
    @if($canRecord)
        <dialog id="audit-dialog" @if($reopen) data-reopen-audit @endif
                aria-labelledby="audit-dialog-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form id="audit-form" method="POST"
                  action="{{ $reopen ? route('stores.audits.store', [$store, $reopen['id']]) : '#' }}"
                  data-submit-spinner data-loading-text="Recording…">
                @csrf
                <input type="hidden" name="_dialog" value="audit">
                <input type="hidden" name="_audit_item" id="audit-item-id" value="{{ $reopen['id'] ?? '' }}">

                <div class="border-b border-slate-100 bg-indigo-50/60 px-5 py-4">
                    <h3 id="audit-dialog-title" class="text-base font-bold tracking-tight text-slate-900">Record audit</h3>
                    <p id="audit-item-name" class="mt-0.5 break-words text-sm font-semibold text-indigo-900">{{ $reopen['description'] ?? '' }}</p>
                </div>

                <div class="space-y-4 p-5">
                    <p class="text-xs leading-5 text-slate-600">Count what is physically available and enter it below. The expected quantity is deliberately not shown.</p>

                    <div>
                        <label for="audit-counted" class="block text-sm font-semibold text-slate-700">
                            Quantity counted (<span class="js-audit-unit">{{ $reopen['unit'] ?? 'unit' }}</span>)
                        </label>
                        <input id="audit-counted" name="counted_quantity" type="text" inputmode="decimal" autocomplete="off" required
                               value="{{ $reopen ? old('counted_quantity') : '' }}"
                               class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('counted_quantity') ? $inputErr : $inputOk }}">
                        @if($reopen)@error('counted_quantity')<p data-audit-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        @if($reopen)@error('item')<p data-audit-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>

                    <div>
                        <label for="audit-note" class="block text-sm font-semibold text-slate-700">Note <span class="font-normal text-slate-500">(required if the count is more than {{ $qty($tolerance) }} short)</span></label>
                        <textarea id="audit-note" name="note" rows="3" maxlength="1000"
                                  class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('note') ? $inputErr : $inputOk }}">{{ $reopen ? old('note') : '' }}</textarea>
                        @if($reopen)@error('note')<p data-audit-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record audit</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
@endsection
