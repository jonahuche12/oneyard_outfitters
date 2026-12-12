@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-1';
    $inputOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr = 'border-red-300 focus:border-red-500 focus:ring-red-500';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">Store reserve</span>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Daily reserve transfers</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                After a store closes its day, {{ rtrim(rtrim(number_format((float) config('stores.daily_reserve_rate', 0.01) * 100, 2), '0'), '.') }}% of every sale is set aside.
                Transfer each day's amount to the right account, then confirm it here.
            </p>
        </div>
    </section>

    @if (session('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    @if ($errors->has('reserve'))
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('reserve') }}</div>
    @endif

    <section aria-label="Reserve figures" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        <article class="rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Days waiting</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-amber-950">{{ $pending->count() }}</p>
        </article>
        <article class="rounded-xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">To transfer now</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-rose-950">{{ $naira($pendingTotal) }}</p>
        </article>
        <article class="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Confirmed so far</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-950">{{ $naira($confirmedTotal) }}</p>
        </article>
    </section>

    <nav class="flex gap-2" aria-label="Reserve tabs">
        <a href="{{ route('store-reserves.index') }}"
           class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === 'pending' ? 'bg-indigo-700 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">Awaiting transfer ({{ $pending->count() }})</a>
        <a href="{{ route('store-reserves.index', ['tab' => 'confirmed']) }}"
           class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === 'confirmed' ? 'bg-indigo-700 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">Confirmed</a>
    </nav>

    @if ($tab === 'pending')
        @if ($pending->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center">
                <p class="text-sm font-bold text-slate-700">Nothing is waiting for transfer.</p>
                <p class="mt-1 text-xs text-slate-500">A reserve appears here when a store closes a day that had sales.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($pending as $row)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3">
                            <div class="min-w-0">
                                <h2 class="break-words text-sm font-bold text-slate-950">{{ $row->store?->name ?? 'Store #'.$row->store_id }}</h2>
                                <p class="text-xs text-slate-500">{{ $row->business_date->format('l, j M Y') }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Awaiting transfer</span>
                        </div>

                        <div class="px-4 py-3">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Amount to transfer</p>
                            <p class="mt-1 text-2xl font-bold tabular-nums text-slate-950">{{ $naira($row->amount) }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                {{ $row->sales_count }} {{ $row->sales_count === 1 ? 'sale' : 'sales' }} totalling {{ $naira($row->sales_total) }}
                                at {{ rtrim(rtrim(number_format((float) $row->rate * 100, 2), '0'), '.') }}%
                            </p>
                        </div>

                        <div class="border-t border-slate-100 px-4 py-3">
                            @can('confirm', $row)
                                <button type="button" data-reserve-open
                                        data-action="{{ route('store-reserves.confirm', $row) }}"
                                        data-id="{{ $row->id }}"
                                        data-store="{{ $row->store?->name }}"
                                        data-day="{{ $row->business_date->format('l, j M Y') }}"
                                        data-amount="{{ $naira($row->amount) }}"
                                        class="oy-btn oy-btn-primary min-h-10 w-full justify-center">Confirm transfer</button>
                            @else
                                <p class="text-center text-xs text-slate-500">You work in this store, so someone else must confirm it.</p>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($confirmed->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-slate-500">No reserve has been confirmed yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Store</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Business day</th>
                                <th scope="col" class="px-4 py-3 text-right">Amount</th>
                                <th scope="col" class="px-4 py-3">Account</th>
                                <th scope="col" class="px-4 py-3">Reference</th>
                                <th scope="col" class="px-4 py-3">Confirmed by</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($confirmed as $row)
                                <tr class="align-top">
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $row->store?->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row->business_date->format('j M Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-slate-900">{{ $naira($row->amount) }}</td>
                                    <td class="max-w-[14rem] break-words px-4 py-3 text-slate-700">{{ $row->account }}</td>
                                    <td class="max-w-[10rem] break-words px-4 py-3 text-slate-700">{{ $row->reference ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-700">
                                        {{ $row->confirmer?->name }}
                                        <span class="block text-xs text-slate-500">{{ $row->confirmed_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i a') }}</span>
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

    <dialog id="reserve-confirm-dialog" @if ($reopen) data-reopen-reserve @endif
            aria-labelledby="reserve-dialog-title"
            class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
        <form id="reserve-confirm-form" method="POST"
              action="{{ $reopen ? route('store-reserves.confirm', $reopen) : '#' }}"
              data-submit-spinner data-loading-text="Confirming…">
            @csrf
            <input type="hidden" name="_reserve" id="reserve-id" value="{{ $reopen->id ?? '' }}">

            <div class="border-b border-slate-100 bg-indigo-50/60 px-5 py-4">
                <h3 id="reserve-dialog-title" class="text-base font-bold tracking-tight text-slate-900">Confirm reserve transfer</h3>
                <p id="reserve-store" class="mt-0.5 break-words text-sm font-semibold text-indigo-900">{{ $reopen?->store?->name }}</p>
                <p id="reserve-day" class="text-xs text-slate-600">{{ $reopen?->business_date->format('l, j M Y') }}</p>
                <p id="reserve-amount" class="mt-1 text-lg font-bold tabular-nums text-slate-900">{{ $reopen ? $naira($reopen->amount) : '' }}</p>
            </div>

            <div class="space-y-4 p-5">
                <p class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600">
                    Confirm only after the money has been transferred. This adds the exact amount to the store reserve and cannot be undone.
                </p>

                <div>
                    <label for="reserve-account" class="block text-sm font-semibold text-slate-700">Account it was transferred to</label>
                    <input id="reserve-account" name="account" type="text" maxlength="150" required data-default="{{ config('stores.reserve_default_account') }}"
                           value="{{ $reopen ? old('account') : config('stores.reserve_default_account') }}"
                           class="mt-1.5 {{ $inputBase }} {{ $reopen && $errors->has('account') ? $inputErr : $inputOk }}">
                    @if ($reopen) @error('account')<p data-reserve-error class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                </div>

                <div>
                    <label for="reserve-reference" class="block text-sm font-semibold text-slate-700">Transfer reference <span class="font-normal text-slate-400">(optional)</span></label>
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

            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Confirm transfer</button>
            </div>
        </form>
    </dialog>
</div>
@endsection
