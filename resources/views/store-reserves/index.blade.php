@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-1';
    $inputOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr = 'border-red-300 focus:border-red-500 focus:ring-red-500';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                <svg class="h-3.5 w-3.5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                Store reserve
            </span>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Daily reserve transfers</h1>
            <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-400 sm:text-sm">
                After a store closes its day, {{ rtrim(rtrim(number_format((float) config('stores.daily_reserve_rate', 0.01) * 100, 2), '0'), '.') }}% of every sale is set aside.
                Transfer each day's amount to the right account, then confirm it here.
            </p>
        </div>
    </section>

    {{-- Feedback --}}
    @if (session('success'))
        <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
            <span class="min-w-0 break-words">{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->has('reserve'))
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
            <span class="min-w-0 break-words">{{ $errors->first('reserve') }}</span>
        </div>
    @endif

    {{-- Reserve figures --}}
    <section aria-label="Reserve figures" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        <article class="flex items-center gap-3 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4 shadow-sm">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Days waiting</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-amber-950">{{ $pending->count() }}</p>
            </div>
        </article>
        <article class="flex items-center gap-3 rounded-xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-4 shadow-sm">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 7h13M16 3l4 4-4 4"/><path d="M17 17H4M8 13l-4 4 4 4"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">To transfer now</p>
                <p class="mt-1 break-words text-2xl font-bold tabular-nums text-rose-950">{{ $naira($pendingTotal) }}</p>
            </div>
        </article>
        <article class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-4 shadow-sm">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
            </span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Confirmed so far</p>
                <p class="mt-1 break-words text-2xl font-bold tabular-nums text-emerald-950">{{ $naira($confirmedTotal) }}</p>
            </div>
        </article>
    </section>

    {{-- Tabs --}}
    <nav class="grid grid-cols-2 gap-2 sm:flex" aria-label="Reserve tabs">
        <a href="{{ route('store-reserves.index') }}"
           @if ($tab === 'pending') aria-current="page" @endif
           class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-full px-4 py-2 text-center text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-indigo-300 sm:text-sm {{ $tab === 'pending' ? 'bg-indigo-700 text-white shadow-sm' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            <span>Awaiting transfer ({{ $pending->count() }})</span>
        </a>
        <a href="{{ route('store-reserves.index', ['tab' => 'confirmed']) }}"
           @if ($tab === 'confirmed') aria-current="page" @endif
           class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-full px-4 py-2 text-center text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-indigo-300 sm:text-sm {{ $tab === 'confirmed' ? 'bg-indigo-700 text-white shadow-sm' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
            <span>Confirmed</span>
        </a>
    </nav>

    @if ($tab === 'pending')
        @if ($pending->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                </span>
                <p class="mt-3 text-sm font-bold text-slate-700">Nothing is waiting for transfer.</p>
                <p class="mt-1 text-xs text-slate-500">A reserve appears here when a store closes a day that had sales.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($pending as $row)
                    <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <h2 class="break-words text-sm font-bold text-slate-950">{{ $row->store?->name ?? 'Store #'.$row->store_id }}</h2>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $row->business_date->format('l, j M Y') }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Awaiting transfer</span>
                        </div>

                        <div class="flex-1 space-y-3 px-4 py-4">
                            <div class="rounded-xl border border-rose-100 bg-rose-50/60 p-3">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Amount to transfer</p>
                                <p class="mt-1 break-words text-2xl font-bold tabular-nums text-slate-950">{{ $naira($row->amount) }}</p>
                            </div>
                            <p class="flex items-start gap-2 text-xs leading-relaxed text-slate-500">
                                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h2l2.2 11h9.5l2-7H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg>
                                <span>
                                    {{ $row->sales_count }} {{ $row->sales_count === 1 ? 'sale' : 'sales' }} totalling {{ $naira($row->sales_total) }}
                                    at {{ rtrim(rtrim(number_format((float) $row->rate * 100, 2), '0'), '.') }}%
                                </span>
                            </p>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-3">
                            @can('confirm', $row)
                                <button type="button" data-reserve-open
                                        data-action="{{ route('store-reserves.confirm', $row) }}"
                                        data-id="{{ $row->id }}"
                                        data-store="{{ $row->store?->name }}"
                                        data-day="{{ $row->business_date->format('l, j M Y') }}"
                                        data-amount="{{ $naira($row->amount) }}"
                                        class="oy-btn oy-btn-primary min-h-10 w-full justify-center">Confirm transfer</button>
                            @else
                                <p class="flex items-start justify-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-center text-xs text-amber-800">
                                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    <span>You work in this store, so someone else must confirm it.</span>
                                </p>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($confirmed->isEmpty())
                <div class="px-5 py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                    </span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No reserve has been confirmed yet.</p>
                </div>
            @else
                {{-- Mobile cards --}}
                <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                    @foreach ($confirmed as $row)
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="break-words text-sm font-bold text-slate-900">{{ $row->store?->name }}</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $row->business_date->format('j M Y') }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">Confirmed</span>
                            </div>

                            <div class="mt-3 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                <p class="text-xs font-semibold text-emerald-700">Amount</p>
                                <p class="mt-1 break-words text-base font-bold tabular-nums text-emerald-950">{{ $naira($row->amount) }}</p>
                            </div>

                            <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Account</span>
                                    <span class="min-w-0 break-words text-right font-medium text-slate-800">{{ $row->account }}</span>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Reference</span>
                                    <span class="min-w-0 break-words text-right font-medium text-slate-800">{{ $row->reference ?: '—' }}</span>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Confirmed by</span>
                                    <span class="text-right font-medium text-slate-800">
                                        {{ $row->confirmer?->name }}
                                        <span class="mt-0.5 block font-normal text-slate-500">{{ $row->confirmed_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i a') }}</span>
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Store</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Business day</th>
                                <th scope="col" class="px-4 py-3 text-right text-emerald-700">Amount</th>
                                <th scope="col" class="px-4 py-3">Account</th>
                                <th scope="col" class="px-4 py-3">Reference</th>
                                <th scope="col" class="px-4 py-3">Confirmed by</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($confirmed as $row)
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $row->store?->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row->business_date->format('j M Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($row->amount) }}</td>
                                    <td class="max-w-[14rem] break-words px-4 py-3 text-slate-700">{{ $row->account }}</td>
                                    <td class="max-w-[10rem] break-words px-4 py-3 text-slate-700">{{ $row->reference ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-700">
                                        <span class="font-medium text-slate-800">{{ $row->confirmer?->name }}</span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ $row->confirmed_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i a') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $confirmed->links() }}</div>
            @endif
        </section>
    @endif

    {{-- Confirm transfer dialog --}}
    <dialog id="reserve-confirm-dialog" @if ($reopen) data-reopen-reserve @endif
            aria-labelledby="reserve-dialog-title"
            class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
        <form id="reserve-confirm-form" method="POST"
              action="{{ $reopen ? route('store-reserves.confirm', $reopen) : '#' }}"
              data-submit-spinner data-loading-text="Confirming…">
            @csrf
            <input type="hidden" name="_reserve" id="reserve-id" value="{{ $reopen->id ?? '' }}">

            <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 7h13M16 3l4 4-4 4"/><path d="M17 17H4M8 13l-4 4 4 4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="reserve-dialog-title" class="text-base font-bold tracking-tight text-slate-900">Confirm reserve transfer</h3>
                        <p id="reserve-store" class="mt-0.5 break-words text-sm font-semibold text-indigo-900">{{ $reopen?->store?->name }}</p>
                        <p id="reserve-day" class="text-xs text-slate-600">{{ $reopen?->business_date->format('l, j M Y') }}</p>
                        <p id="reserve-amount" class="mt-1 break-words text-xl font-bold tabular-nums text-slate-900">{{ $reopen ? $naira($reopen->amount) : '' }}</p>
                    </div>
                </div>
            </div>

            <div class="space-y-4 p-4 sm:p-6">
                <p class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs leading-5 text-amber-900">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    <span>Confirm only after the money has been transferred. This adds the exact amount to the store reserve and cannot be undone.</span>
                </p>

                <div>
                    <label for="reserve-account" class="block text-sm font-semibold text-slate-700">Account it was transferred to</label>
                    <input id="reserve-account" name="account" type="text" maxlength="150" required data-default="{{ config('stores.reserve_default_account') }}"
                           value="{{ $reopen ? old('account') : config('stores.reserve_default_account') }}"
                           class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('account') ? $inputErr : $inputOk }}">
                    @if ($reopen) @error('account')<p data-reserve-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                </div>

                <div>
                    <label for="reserve-reference" class="block text-sm font-semibold text-slate-700">Transfer reference <span class="font-normal text-slate-500">(optional)</span></label>
                    <input id="reserve-reference" name="reference" type="text" maxlength="100"
                           value="{{ $reopen ? old('reference') : '' }}"
                           class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('reference') ? $inputErr : $inputOk }}">
                    @if ($reopen) @error('reference')<p data-reserve-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                </div>

                <div>
                    <label for="reserve-note" class="block text-sm font-semibold text-slate-700">Note <span class="font-normal text-slate-500">(optional)</span></label>
                    <textarea id="reserve-note" name="note" rows="2" maxlength="500"
                              class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('note') ? $inputErr : $inputOk }}">{{ $reopen ? old('note') : '' }}</textarea>
                    @if ($reopen) @error('note')<p data-reserve-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button" data-close-dialog class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">Cancel</button>
                <button type="submit" class="oy-btn oy-btn-primary min-h-10 w-full justify-center sm:w-auto">Confirm transfer</button>
            </div>
        </form>
    </dialog>
</div>
@endsection