@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);

    // Status pill tones (Design Standard v1).
    $statusStyle = [
        'open'      => 'bg-amber-50 text-amber-700 ring-amber-200',
        'settled'   => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
    $statusDefault = 'bg-slate-100 text-slate-700 ring-slate-200';

    // Shared input styling.
    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-1';
    $inputOk   = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr  = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $fileInput = 'mt-1.5 block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:cursor-pointer file:rounded-l-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100';

    // Reopen the create modal only for errors that did not come from a per-debt modal.
    $createReopen = $errors->any() && ! old('_dialog');
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and primary action --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                {{ $store->name }}
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
                            Debts
                        </span>
                        <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[11px] font-bold text-cyan-300 sm:text-xs">{{ $store->name }}</span>
                    </div>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store debts</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">Money this store owes to others. Payments are made from outside the store's cash and never change the daily cash count.</p>
                </div>

                @can('create', [\App\Models\StoreDebt::class, $store])
                    <button type="button" data-open-dialog="debt-create-dialog"
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3 text-xs font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:w-auto sm:text-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Record a debt
                    </button>
                @endcan
            </div>
        </div>
    </section>

    {{-- Key figures --}}
    <section aria-label="Debt figures" class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
        <article class="min-w-0 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Open debts</p>
                    <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-indigo-950 sm:text-2xl">{{ $openCount }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Total still owed</p>
                    <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-amber-950 sm:text-2xl">{{ $naira($totalOutstanding) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/></svg>
                </span>
            </div>
        </article>
    </section>

    {{-- Debts --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Debts</h2>
            </div>
            @can('create', [\App\Models\StoreDebt::class, $store])
                <button type="button" data-open-dialog="debt-create-dialog" class="oy-btn oy-btn-primary min-h-10 w-full justify-center gap-2 sm:w-auto">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Record a debt
                </button>
            @endcan
        </div>

        @if($debts->isEmpty())
            <div class="p-3 sm:p-5">
                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700">No debts recorded</p>
                </div>
            </div>
        @else
            @php
                // Same arithmetic as before, computed once per debt and reused by the card and table layouts.
                $debtTotals = [];
                foreach ($debts as $d) {
                    $p = '0.00';
                    foreach ($d->payments as $pay) { $p = bcadd($p, number_format((float) $pay->amount, 2, '.', ''), 2); }
                    $owed = bcadd(number_format((float) $d->amount, 2, '.', ''), number_format((float) $d->additions->sum('amount'), 2, '.', ''), 2);
                    $debtTotals[$d->id] = [
                        'paid' => $p,
                        'owed' => $owed,
                        'left' => bcsub($owed, $p, 2),
                    ];
                }
            @endphp

            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($debts as $debt)
                        @php
                            $paid = $debtTotals[$debt->id]['paid'];
                            $left = $debtTotals[$debt->id]['left'];
                            $showActions = auth()->user()?->can('recordPayment', $debt)
                                || (auth()->user()?->can('cancel', $debt) && $debt->payments->isEmpty());
                        @endphp
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-bold text-slate-900">{{ $debt->creditor_name }}</p>
                                    <p class="mt-0.5 break-words text-xs text-slate-500">{{ $debt->creditor_phone }}</p>
                                </div>
                                <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyle[$debt->status] ?? $statusDefault }}">{{ \Illuminate\Support\Str::headline($debt->status) }}</span>
                            </div>

                            @if($debt->description)
                                <p class="mt-2 break-words rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $debt->description }}</p>
                            @endif
                            @if($debt->account_last_four)
                                <p class="mt-2 flex items-start gap-1.5 break-words text-xs text-slate-500">
                                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                                    <span>{{ config('banks.'.$debt->bank_code) ?? $debt->bank_code }} ending {{ $debt->account_last_four }} ({{ $debt->account_name }})</span>
                                </p>
                            @endif

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Amount</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-slate-900">{{ $naira($debtTotals[$debt->id]['owed']) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Paid</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-900">{{ $naira($paid) }}</p>
                                </div>
                                <div class="rounded-lg border border-amber-100 bg-amber-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Still owed</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-amber-900">{{ $naira($debt->status === 'open' ? $left : 0) }}</p>
                                </div>
                                <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Due</p>
                                    <p class="mt-1 text-sm font-bold text-indigo-900">{{ $debt->due_date?->format('j M Y') ?? '—' }}</p>
                                </div>
                            </div>

                            @if($debt->payments->isNotEmpty())
                                <details class="mt-3 rounded-lg border border-indigo-100 bg-indigo-50/40 text-xs text-slate-600">
                                    <summary class="flex min-h-10 cursor-pointer items-center gap-1.5 px-3 font-semibold text-indigo-700">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
                                        Payments ({{ $debt->payments->count() }})
                                    </summary>
                                    <ul class="space-y-2 border-t border-indigo-100 px-3 py-2">
                                        @foreach($debt->payments as $p)
                                            <li class="break-words">
                                                <span class="font-semibold tabular-nums text-slate-900">{{ $naira($p->amount) }}</span>
                                                · {{ $p->paid_at->format('j M Y') }} · {{ $p->recorder?->name }}
                                                @if($p->reference) · {{ $p->reference }}@endif
                                                @if($p->receipt_path)
                                                    · <a href="{{ route('stores.debts.receipt', [$store, $debt, $p]) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-700 underline">Receipt</a>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif

                            @if($debt->additions->isNotEmpty())
                                <ul class="mt-3 space-y-1 rounded-lg bg-amber-50/60 px-3 py-2 text-xs text-slate-600">
                                    @foreach($debt->additions as $add)
                                        <li class="break-words"><span class="font-semibold tabular-nums text-amber-800">+{{ $naira($add->amount) }}</span> · {{ $add->created_at->format('j M Y') }} · {{ $add->recorder?->name }} · {{ $add->reason }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if($debt->status === 'cancelled' && $debt->cancellation_reason)
                                <p class="mt-3 break-words rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">Cancelled: {{ $debt->cancellation_reason }}</p>
                            @endif

                            @if($showActions)
                                <div class="mt-3 flex flex-col gap-2 border-t border-slate-100 pt-3">
                                    @can('recordPayment', $debt)
                                        <button type="button" data-open-dialog="debt-pay-{{ $debt->id }}" class="oy-btn oy-btn-primary min-h-10 w-full justify-center">Record payment</button>
                                        <button type="button" data-open-dialog="debt-add-{{ $debt->id }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center">Add amount</button>
                                    @endcan
                                    @can('cancel', $debt)
                                        @if($debt->payments->isEmpty())
                                            <button type="button" data-open-dialog="debt-cancel-{{ $debt->id }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center">Cancel</button>
                                        @endif
                                    @endcan
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Owed to</th>
                                <th scope="col" class="px-4 py-3 text-right">Amount</th>
                                <th scope="col" class="px-4 py-3 text-right text-emerald-700">Paid</th>
                                <th scope="col" class="px-4 py-3 text-right text-amber-700">Still owed</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Due</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($debts as $debt)
                                @php
                                    $paid = $debtTotals[$debt->id]['paid'];
                                    $left = $debtTotals[$debt->id]['left'];
                                @endphp
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $debt->creditor_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $debt->creditor_phone }}</p>
                                        @if($debt->description)<p class="mt-1 break-words text-xs text-slate-600">{{ $debt->description }}</p>@endif
                                        @if($debt->account_last_four)
                                            <p class="mt-1 text-xs text-slate-500">{{ config('banks.'.$debt->bank_code) ?? $debt->bank_code }} ending {{ $debt->account_last_four }} ({{ $debt->account_name }})</p>
                                        @endif
                                        @if($debt->payments->isNotEmpty())
                                            <details class="mt-2 text-xs text-slate-600">
                                                <summary class="inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">Payments ({{ $debt->payments->count() }})</summary>
                                                <ul class="mt-2 space-y-1">
                                                    @foreach($debt->payments as $p)
                                                        <li class="break-words">
                                                            <span class="font-semibold tabular-nums text-slate-900">{{ $naira($p->amount) }}</span>
                                                            · {{ $p->paid_at->format('j M Y') }} · {{ $p->recorder?->name }}
                                                            @if($p->reference) · {{ $p->reference }}@endif
                                                            @if($p->receipt_path)
                                                                · <a href="{{ route('stores.debts.receipt', [$store, $debt, $p]) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-700 underline">Receipt</a>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                        @if($debt->additions->isNotEmpty())
                                            <ul class="mt-2 space-y-1 rounded-lg bg-amber-50/60 px-3 py-2 text-xs text-slate-600">
                                                @foreach($debt->additions as $add)
                                                    <li class="break-words"><span class="font-semibold tabular-nums text-amber-800">+{{ $naira($add->amount) }}</span> · {{ $add->created_at->format('j M Y') }} · {{ $add->recorder?->name }} · {{ $add->reason }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if($debt->status === 'cancelled' && $debt->cancellation_reason)
                                            <p class="mt-1 text-xs text-slate-500">Cancelled: {{ $debt->cancellation_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">{{ $naira($debtTotals[$debt->id]['owed']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($paid) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-amber-800">{{ $naira($debt->status === 'open' ? $left : 0) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $debt->due_date?->format('j M Y') ?? '—' }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyle[$debt->status] ?? $statusDefault }}">{{ \Illuminate\Support\Str::headline($debt->status) }}</span></td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            @can('recordPayment', $debt)
                                                <button type="button" data-open-dialog="debt-pay-{{ $debt->id }}" class="oy-btn oy-btn-primary">Record payment</button>
                                                <button type="button" data-open-dialog="debt-add-{{ $debt->id }}" class="oy-btn oy-btn-secondary">Add amount</button>
                                            @endcan
                                            @can('cancel', $debt)
                                                @if($debt->payments->isEmpty())
                                                    <button type="button" data-open-dialog="debt-cancel-{{ $debt->id }}" class="oy-btn oy-btn-secondary">Cancel</button>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $debts->links() }}</div>
        @endif
    </section>

    {{-- Record a debt dialog --}}
    @can('create', [\App\Models\StoreDebt::class, $store])
        <dialog id="debt-create-dialog" @if($createReopen) data-reopen-create @endif
                aria-labelledby="debt-create-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('stores.debts.store', $store) }}" data-submit-spinner data-loading-text="Saving…" class="flex max-h-[90vh] flex-col">
                @csrf

                <div class="flex shrink-0 items-start gap-3 border-b border-slate-100 bg-emerald-50/60 px-5 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 id="debt-create-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Record a debt</h3>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Bank details are optional; if you give an account number, also give the bank and account name.</p>
                    </div>
                    <button type="button" data-close-dialog aria-label="Close"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <div class="grid gap-4 overflow-y-auto p-5 sm:grid-cols-2 sm:gap-5">
                    @foreach([
                        ['creditor_name', 'Name or nickname', 'text'],
                        ['creditor_phone', 'Phone number', 'tel'],
                        ['amount', 'Amount owed (₦)', 'text'],
                        ['due_date', 'Due date — optional', 'date'],
                    ] as [$name, $label, $type])
                        <div class="min-w-0">
                            <label for="debt-{{ $name }}" class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
                            <div class="relative mt-1.5">
                                @if($name === 'amount')
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                @endif
                                <input id="debt-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="off"
                                       @if($name === 'amount') inputmode="decimal" @endif
                                       value="{{ old($name) }}"
                                       aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                       class="{{ $inputBase }} {{ $errors->has($name) ? $inputErr : $inputOk }} {{ $name === 'amount' ? 'pl-8' : '' }}">
                            </div>
                            @error($name)<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <div class="min-w-0 sm:col-span-2">
                        <label for="debt-description" class="block text-sm font-semibold text-slate-700">What it is for — optional</label>
                        <textarea id="debt-description" name="description" rows="2" maxlength="2000"
                                  aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                                  class="mt-1.5 {{ $inputBase }} {{ $errors->has('description') ? $inputErr : $inputOk }}">{{ old('description') }}</textarea>
                        @error('description')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Bank details group (all optional) --}}
                    <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 sm:col-span-2 sm:p-4">
                        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-blue-700">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                            </span>
                            Bank details
                        </p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3 sm:gap-4">
                            <div class="min-w-0">
                                <label for="debt-bank_code" class="block text-sm font-semibold text-blue-800">Bank — optional</label>
                                <select id="debt-bank_code" name="bank_code"
                                        aria-invalid="{{ $errors->has('bank_code') ? 'true' : 'false' }}"
                                        class="mt-1.5 {{ $inputBase }} {{ $errors->has('bank_code') ? $inputErr : 'border-slate-300 focus:border-blue-500 focus:ring-blue-500' }}">
                                    <option value="">No bank details</option>
                                    @foreach($banks as $code => $name)
                                        <option value="{{ $code }}" @selected(old('bank_code') === (string) $code)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('bank_code')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="min-w-0">
                                <label for="debt-account_name" class="block text-sm font-semibold text-blue-800">Account name — optional</label>
                                <input id="debt-account_name" name="account_name" type="text" autocomplete="off" value="{{ old('account_name') }}"
                                       aria-invalid="{{ $errors->has('account_name') ? 'true' : 'false' }}"
                                       class="mt-1.5 {{ $inputBase }} {{ $errors->has('account_name') ? $inputErr : 'border-slate-300 focus:border-blue-500 focus:ring-blue-500' }}">
                                @error('account_name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="min-w-0">
                                <label for="debt-account_number" class="block text-sm font-semibold text-blue-800">Account number — optional</label>
                                <input id="debt-account_number" name="account_number" type="text" inputmode="numeric" maxlength="10" autocomplete="off"
                                       aria-invalid="{{ $errors->has('account_number') ? 'true' : 'false' }}"
                                       class="mt-1.5 {{ $inputBase }} {{ $errors->has('account_number') ? $inputErr : 'border-slate-300 focus:border-blue-500 focus:ring-blue-500' }}">
                                @error('account_number')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record debt</button>
                </div>
            </form>
        </dialog>
    @endcan

    {{-- Per-debt dialogs --}}
    @foreach($debts as $debt)
        @can('recordPayment', $debt)
            @php $mine = (string) old('debt_id') === (string) $debt->id && old('_dialog') === 'pay'; @endphp
            <dialog id="debt-pay-{{ $debt->id }}" @if($mine && $errors->any()) data-reopen-debt @endif
                    aria-labelledby="debt-pay-title-{{ $debt->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.debts.pay', [$store, $debt]) }}" enctype="multipart/form-data" data-submit-spinner data-loading-text="Recording…">
                    @csrf
                    <input type="hidden" name="debt_id" value="{{ $debt->id }}">
                    <input type="hidden" name="_dialog" value="pay">

                    <div class="flex items-center gap-3 border-b border-slate-100 bg-emerald-50/60 px-5 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/></svg>
                        </span>
                        <h3 id="debt-pay-title-{{ $debt->id }}" class="text-base font-bold tracking-tight text-slate-900">Record a payment</h3>
                    </div>

                    <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5">
                        <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600 sm:text-sm">
                            <span class="mt-0.5 shrink-0 text-slate-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
                            </span>
                            <p class="min-w-0 break-words">
                                {{ $debt->creditor_name }} is still owed <span class="font-semibold tabular-nums text-slate-900">{{ $naira($debt->outstandingAmount()) }}</span>. This money comes from outside the store's cash.
                            </p>
                        </div>

                        <div>
                            <label for="debt-pay-amount-{{ $debt->id }}" class="block text-sm font-semibold text-emerald-800">Amount paid (₦)</label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                <input id="debt-pay-amount-{{ $debt->id }}" name="amount" type="text" inputmode="decimal" required value="{{ $mine ? old('amount') : '' }}"
                                       class="{{ $inputBase }} pl-8 {{ $mine && $errors->has('amount') ? $inputErr : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500' }}">
                            </div>
                            @if($mine)@error('amount')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>

                        <div>
                            <label for="debt-pay-reference-{{ $debt->id }}" class="block text-sm font-semibold text-slate-700">Reference — optional</label>
                            <input id="debt-pay-reference-{{ $debt->id }}" name="reference" type="text" maxlength="100" value="{{ $mine ? old('reference') : '' }}"
                                   class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">
                        </div>

                        <div>
                            <label for="debt-pay-note-{{ $debt->id }}" class="block text-sm font-semibold text-slate-700">Note — optional</label>
                            <textarea id="debt-pay-note-{{ $debt->id }}" name="note" rows="2" maxlength="500"
                                      class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">{{ $mine ? old('note') : '' }}</textarea>
                        </div>

                        <div>
                            <label for="debt-pay-receipt-{{ $debt->id }}" class="block text-sm font-semibold text-slate-700">Receipt — optional <span class="font-normal text-slate-500">(JPG, PNG or WebP, up to 5 MB)</span></label>
                            <input id="debt-pay-receipt-{{ $debt->id }}" name="receipt" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $fileInput }}">
                            @if($mine)@error('receipt')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Close</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record payment</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('cancel', $debt)
            @if($debt->payments->isEmpty())
                @php $mineCancel = (string) old('debt_id') === (string) $debt->id && old('_dialog') === 'cancel'; @endphp
                <dialog id="debt-cancel-{{ $debt->id }}" @if($mineCancel && $errors->any()) data-reopen-debt @endif
                        aria-labelledby="debt-cancel-title-{{ $debt->id }}"
                        class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                    <form method="POST" action="{{ route('stores.debts.cancel', [$store, $debt]) }}" data-submit-spinner data-loading-text="Cancelling…">
                        @csrf
                        <input type="hidden" name="debt_id" value="{{ $debt->id }}">
                        <input type="hidden" name="_dialog" value="cancel">

                        <div class="flex items-center gap-3 border-b border-slate-100 bg-rose-50/60 px-5 py-4">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                            </span>
                            <h3 id="debt-cancel-title-{{ $debt->id }}" class="text-base font-bold tracking-tight text-slate-900">Cancel this debt?</h3>
                        </div>

                        <div class="space-y-4 p-5">
                            <p class="text-sm text-slate-600">Only a debt nobody has paid towards can be cancelled. Use this for entries made by mistake.</p>
                            <div>
                                <label for="debt-cancel-reason-{{ $debt->id }}" class="block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                                <textarea id="debt-cancel-reason-{{ $debt->id }}" name="reason" rows="3" required minlength="10" maxlength="500"
                                          class="mt-1.5 {{ $inputBase }} {{ $mineCancel && $errors->has('reason') ? $inputErr : $inputOk }}">{{ $mineCancel ? old('reason') : '' }}</textarea>
                                @if($mineCancel)@error('reason')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                            </div>
                        </div>

                        <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                            <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Keep debt</button>
                            <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Cancel debt</button>
                        </div>
                    </form>
                </dialog>
            @endif
        @endcan
    @endforeach
    @foreach($debts as $debt)
        @can('addAmount', $debt)
            @php $mineAdd = (string) old('debt_id') === (string) $debt->id && old('_dialog') === 'add'; @endphp
            <dialog id="debt-add-{{ $debt->id }}" @if($mineAdd && $errors->any()) data-reopen-debt @endif
                    aria-labelledby="debt-add-title-{{ $debt->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.debts.add', [$store, $debt]) }}" data-submit-spinner data-loading-text="Saving…">
                    @csrf
                    <input type="hidden" name="debt_id" value="{{ $debt->id }}">
                    <input type="hidden" name="_dialog" value="add">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-amber-50/60 px-5 py-4">
                        <h3 id="debt-add-title-{{ $debt->id }}" class="text-base font-bold tracking-tight text-slate-900">Add to this debt</h3>
                    </div>
                    <div class="space-y-4 p-5">
                        <p class="text-sm text-slate-600">More was collected from {{ $debt->creditor_name }}. The original amount stays as recorded. Still owed now: <span class="font-semibold tabular-nums">{{ $naira($debt->outstandingAmount()) }}</span>.</p>
                        <div>
                            <label for="debt-add-amount-{{ $debt->id }}" class="block text-sm font-semibold text-slate-700">Amount to add (₦)</label>
                            <input id="debt-add-amount-{{ $debt->id }}" name="amount" type="text" inputmode="decimal" required value="{{ $mineAdd ? old('amount') : '' }}"
                                   class="mt-1.5 {{ $inputBase }} {{ $mineAdd && $errors->has('amount') ? $inputErr : $inputOk }}">
                            @if($mineAdd)@error('amount')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                        <div>
                            <label for="debt-add-reason-{{ $debt->id }}" class="block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                            <textarea id="debt-add-reason-{{ $debt->id }}" name="reason" rows="3" required minlength="10" maxlength="500"
                                      class="mt-1.5 {{ $inputBase }} {{ $mineAdd && $errors->has('reason') ? $inputErr : $inputOk }}">{{ $mineAdd ? old('reason') : '' }}</textarea>
                            @if($mineAdd)@error('reason')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Close</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Add amount</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach
</div>

{{-- Reopen the create modal after a failed submission (guarded so it never double-opens). --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('dialog[data-reopen-create]').forEach(function (dialog) {
            if (!dialog.open && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });
</script>
@endsection