@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);

    // Shared input styling (Design Standard v1).
    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-1';
    $inputOk   = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr  = 'border-red-300 focus:border-red-500 focus:ring-red-500';

    // Reopen the create modal only for errors that did not come from a per-offer modal.
    $createReopen = $errors->any() && ! old('offer_id') && ! old('topup_offer_id');

    // Status pill tones. Only statuses referenced elsewhere in this view are mapped.
    $statusTone = function (string $status): string {
        return match ($status) {
            \App\Models\StoreCreditOffer::STATUS_AWAITING_PERSON => 'bg-amber-50 text-amber-700 ring-amber-200',
            \App\Models\StoreCreditOffer::STATUS_DISPATCHED      => 'bg-blue-50 text-blue-700 ring-blue-200',
            default                                              => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    };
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
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M12 9v6M9.5 10.5c0-.8 1.1-1.5 2.5-1.5s2.5.7 2.5 1.5-1.1 1.5-2.5 1.5-2.5.7-2.5 1.5 1.1 1.5 2.5 1.5"/></svg>
                            Credit
                        </span>
                        <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[11px] font-bold text-cyan-300 sm:text-xs">{{ $store->name }}</span>
                    </div>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store credit</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">Offer cash credit to a person and track it until it is repaid.</p>
                </div>

                @can('create', [\App\Models\StoreCreditOffer::class, $store])
                    <button type="button" data-open-dialog="credit-create-dialog"
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3 text-xs font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:w-auto sm:text-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        New credit offer
                    </button>
                @endcan
            </div>
        </div>
    </section>

    {{-- Key figures --}}
    <section aria-label="Credit figures" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        <article class="min-w-0 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Credit limit</p>
                    <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-indigo-950 sm:text-2xl">₦{{ number_format((float) $cap, 2) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 14 4-4"/><path d="M3.3 17a9 9 0 1 1 17.4 0"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Credit out now</p>
                    <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-amber-950 sm:text-2xl">₦{{ number_format((float) $capUsed, 2) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">Unpaid sale balances plus cash credit not yet repaid.</p>
        </article>

        <article class="min-w-0 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Room left</p>
                    <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-emerald-950 sm:text-2xl">₦{{ number_format((float) $capRoom, 2) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/></svg>
                </span>
            </div>
        </article>
    </section>

    {{-- Offers --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Offers</h2>
            </div>
            @can('create', [\App\Models\StoreCreditOffer::class, $store])
                <button type="button" data-open-dialog="credit-create-dialog" class="oy-btn oy-btn-primary min-h-10 w-full justify-center gap-2 sm:w-auto">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    New credit offer
                </button>
            @endcan
        </div>

        @if($offers->isEmpty())
            <div class="p-3 sm:p-5">
                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700">No credit offers yet</p>
                </div>
            </div>
        @else
            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($offers as $offer)
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-bold text-slate-900">{{ $offer->person_name }}</p>
                                    <p class="mt-0.5 break-words text-xs text-slate-500">{{ $offer->person_phone }}</p>@if($offer->parent_offer_id)<p class="mt-1 text-[11px] font-semibold text-indigo-700">Top-up of offer #{{ $offer->parent_offer_id }}</p>@endif
                                </div>
                                <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusTone($offer->status) }}">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
                            </div>

                            @if($offer->status === \App\Models\StoreCreditOffer::STATUS_DISPATCHED)
                                <p class="mt-2 text-xs text-slate-500">Outstanding: <span class="font-semibold tabular-nums text-slate-800">₦{{ number_format((float) $offer->outstandingAmount(), 2) }}</span></p>
                            @endif
                            @if($offer->status === \App\Models\StoreCreditOffer::STATUS_AWAITING_PERSON && $offer->token_expires_at?->isPast())
                                <p class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                                    Link expired
                                </p>
                            @endif

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Amount</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-900">₦{{ number_format((float) $offer->amount, 2) }}</p>
                                </div>
                                <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">To repay</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-indigo-900">₦{{ number_format((float) $offer->repayable_amount, 2) }}</p>
                                </div>
                            </div>

                            <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Repay by</span>
                                    <span class="text-right font-medium text-slate-800">{{ $offer->due_date->format('j M Y') }}</span>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Created by</span>
                                    <span class="min-w-0 break-words text-right font-medium text-slate-800">{{ $offer->creator?->name }}</span>
                                </div>
                            </div>

                            @canany(['resend', 'recordRepayment', 'cancel'], $offer)
                                <div class="mt-3 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:flex-wrap">
                                    @can('resend', $offer)
                                        <form method="POST" action="{{ route('stores.credit.resend', [$store, $offer]) }}" data-submit-spinner data-loading-text="Sending…" class="sm:w-auto">
                                            @csrf
                                            <button type="submit" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">Resend link</button>
                                        </form>
                                    @endcan
                                    @can('recordRepayment', $offer)
                                        <button type="button" data-open-dialog="credit-repay-{{ $offer->id }}" class="oy-btn oy-btn-primary min-h-10 w-full justify-center sm:w-auto">Record repayment</button>
                                        @can('topUp', $offer)<button type="button" data-open-dialog="credit-topup-{{ $offer->id }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">Top up</button>@endcan
                                    @endcan
                                    @can('cancel', $offer)
                                        <button type="button" data-open-dialog="credit-cancel-{{ $offer->id }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">Cancel</button>
                                    @endcan
                                </div>
                            @endcanany
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Person</th>
                                <th scope="col" class="px-4 py-3 text-right text-emerald-700">Amount</th>
                                <th scope="col" class="px-4 py-3 text-right text-indigo-700">To repay</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Repay by</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Created by</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($offers as $offer)
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $offer->person_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $offer->person_phone }}</p>@if($offer->parent_offer_id)<p class="mt-1 text-[11px] font-semibold text-indigo-700">Top-up of offer #{{ $offer->parent_offer_id }}</p>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">₦{{ number_format((float) $offer->amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-indigo-800">₦{{ number_format((float) $offer->repayable_amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $offer->due_date->format('j M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusTone($offer->status) }}">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
                                        @if($offer->status === \App\Models\StoreCreditOffer::STATUS_DISPATCHED)
                                            <p class="mt-1 text-xs text-slate-500">Outstanding: <span class="font-semibold tabular-nums text-slate-700">₦{{ number_format((float) $offer->outstandingAmount(), 2) }}</span></p>
                                        @endif
                                        @if($offer->status === \App\Models\StoreCreditOffer::STATUS_AWAITING_PERSON && $offer->token_expires_at?->isPast())
                                            <p class="mt-1 text-xs font-semibold text-amber-700">Link expired</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $offer->creator?->name }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            @can('resend', $offer)
                                                <form method="POST" action="{{ route('stores.credit.resend', [$store, $offer]) }}" data-submit-spinner data-loading-text="Sending…">
                                                    @csrf
                                                    <button type="submit" class="oy-btn oy-btn-secondary">Resend link</button>
                                                </form>
                                            @endcan
                                            @can('recordRepayment', $offer)
                                                <button type="button" data-open-dialog="credit-repay-{{ $offer->id }}" class="oy-btn oy-btn-primary">Record repayment</button>
                                                @can('topUp', $offer)<button type="button" data-open-dialog="credit-topup-{{ $offer->id }}" class="oy-btn oy-btn-secondary">Top up</button>@endcan
                                            @endcan
                                            @can('cancel', $offer)
                                                <button type="button" data-open-dialog="credit-cancel-{{ $offer->id }}" class="oy-btn oy-btn-secondary">Cancel</button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $offers->links() }}</div>
        @endif
    </section>

    {{-- New credit offer dialog --}}
    @can('create', [\App\Models\StoreCreditOffer::class, $store])
        <dialog id="credit-create-dialog" @if($createReopen) data-reopen-create @endif
                aria-labelledby="credit-create-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('stores.credit.store', $store) }}" data-submit-spinner data-loading-text="Creating offer…" class="flex max-h-[90vh] flex-col">
                @csrf

                <div class="flex shrink-0 items-start gap-3 border-b border-slate-100 bg-emerald-50/60 px-5 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 id="credit-create-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">New credit offer</h3>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                            The person receives a link by email to confirm their details and accept the terms. One person can owe at most
                            ₦{{ number_format((float) $personLimit, 2) }} in total across all stores.
                        </p>
                    </div>
                    <button type="button" data-close-dialog aria-label="Close"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-300">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <div class="grid gap-4 overflow-y-auto p-5 sm:grid-cols-2 sm:gap-5">
                    @php
                        $fields = [
                            ['person_name', 'Person\'s full name', 'text', 'name'],
                            ['person_phone', 'Phone number', 'tel', 'tel'],
                            ['person_email', 'Email address', 'email', 'email'],
                            ['amount', 'Amount to advance (₦)', 'text', 'off'],
                            ['commission_percent', 'Commission (%) — optional', 'text', 'off'],
                        ];
                    @endphp

                    @foreach($fields as [$name, $label, $type, $auto])
                        <div class="min-w-0">
                            <label for="credit-{{ $name }}" class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
                            <div class="relative mt-1.5">
                                @if($name === 'amount')
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                @endif
                                <input id="credit-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}"
                                       @if(in_array($name, ['amount', 'commission_percent'])) inputmode="decimal" @endif
                                       value="{{ old($name) }}"
                                       aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                       class="{{ $inputBase }} {{ $errors->has($name) ? $inputErr : $inputOk }} {{ $name === 'amount' ? 'pl-8' : '' }}">
                            </div>
                            @error($name)<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <div class="min-w-0">
                        <label for="credit-due_date" class="block text-sm font-semibold text-slate-700">Repay by</label>
                        <input id="credit-due_date" name="due_date" type="date"
                               min="{{ now(config('stores.timezone'))->addDay()->toDateString() }}"
                               value="{{ old('due_date') }}"
                               aria-invalid="{{ $errors->has('due_date') ? 'true' : 'false' }}"
                               class="mt-1.5 {{ $inputBase }} {{ $errors->has('due_date') ? $inputErr : $inputOk }}">
                        @error('due_date')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Create offer and send link</button>
                </div>
            </form>
        </dialog>
    @endcan

    {{-- Cancel dialogs --}}
    @foreach($offers as $offer)
        @can('cancel', $offer)
            @php $mineCancel = (string) old('offer_id') === (string) $offer->id; @endphp
            <dialog id="credit-cancel-{{ $offer->id }}" @if($mineCancel && $errors->any()) data-reopen @endif
                    aria-labelledby="credit-cancel-title-{{ $offer->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.credit.cancel', [$store, $offer]) }}" data-submit-spinner data-loading-text="Cancelling…">
                    @csrf
                    <input type="hidden" name="offer_id" value="{{ $offer->id }}">

                    <div class="flex items-center gap-3 border-b border-slate-100 bg-rose-50/60 px-5 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </span>
                        <h3 id="credit-cancel-title-{{ $offer->id }}" class="text-base font-bold tracking-tight text-slate-900">Cancel this offer?</h3>
                    </div>

                    <div class="space-y-4 p-5">
                        <p class="text-sm text-slate-600">
                            The offer to {{ $offer->person_name }} (₦{{ number_format((float) $offer->amount, 2) }}) will be closed and the link will stop working.
                        </p>
                        <div>
                            <label for="cancel-reason-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                            <textarea id="cancel-reason-{{ $offer->id }}" name="reason" rows="3" required minlength="10" maxlength="500"
                                      class="mt-1.5 {{ $inputBase }} {{ $mineCancel && $errors->has('reason') ? $inputErr : $inputOk }}">{{ $mineCancel ? old('reason') : '' }}</textarea>
                            @if($mineCancel)@error('reason')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Keep offer</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Cancel offer</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach

    {{-- Repayment dialogs --}}
    @foreach($offers as $offer)
        @can('recordRepayment', $offer)
            @php $mine = (string) old('offer_id') === (string) $offer->id; @endphp
            <dialog id="credit-repay-{{ $offer->id }}" @if($mine && $errors->any()) data-reopen @endif
                    aria-labelledby="credit-repay-title-{{ $offer->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.credit.repay', [$store, $offer]) }}" data-submit-spinner data-loading-text="Recording…">
                    @csrf
                    <input type="hidden" name="offer_id" value="{{ $offer->id }}">

                    <div class="flex items-center gap-3 border-b border-slate-100 bg-emerald-50/60 px-5 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/></svg>
                        </span>
                        <h3 id="credit-repay-title-{{ $offer->id }}" class="text-base font-bold tracking-tight text-slate-900">Record a repayment</h3>
                    </div>

                    <div class="space-y-4 p-5">
                        <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600 sm:text-sm">
                            <span class="mt-0.5 shrink-0 text-slate-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
                            </span>
                            <p class="min-w-0 break-words">
                                {{ $offer->person_name }} still owes <span class="font-semibold tabular-nums text-slate-900">₦{{ number_format((float) $offer->outstandingAmount(), 2) }}</span>.
                                The money is added to today's cash or bank balance.
                            </p>
                        </div>

                        <div>
                            <label for="repay-amount-{{ $offer->id }}" class="block text-sm font-semibold text-emerald-800">Amount received (₦)</label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                <input id="repay-amount-{{ $offer->id }}" name="amount" type="text" inputmode="decimal" required
                                       value="{{ $mine ? old('amount') : '' }}"
                                       class="{{ $inputBase }} pl-8 {{ $mine && $errors->has('amount') ? $inputErr : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500' }}">
                            </div>
                            @if($mine)@error('amount')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>

                        <div>
                            <label for="repay-method-{{ $offer->id }}" class="block text-sm font-semibold text-blue-800">Received as</label>
                            <select id="repay-method-{{ $offer->id }}" name="method" required
                                    class="mt-1.5 {{ $inputBase }} {{ $mine && $errors->has('method') ? $inputErr : 'border-slate-300 focus:border-blue-500 focus:ring-blue-500' }}">
                                <option value="cash" @selected($mine && old('method') === 'cash')>Cash</option>
                                <option value="bank" @selected($mine && old('method') === 'bank')>Bank transfer</option>
                            </select>
                            @if($mine)@error('method')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>

                        <div>
                            <label for="repay-reference-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Reference — optional</label>
                            <input id="repay-reference-{{ $offer->id }}" name="reference" type="text" maxlength="100"
                                   value="{{ $mine ? old('reference') : '' }}"
                                   class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">
                        </div>

                        <div>
                            <label for="repay-note-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Note — optional</label>
                            <textarea id="repay-note-{{ $offer->id }}" name="note" rows="2" maxlength="500"
                                      class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">{{ $mine ? old('note') : '' }}</textarea>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Close</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record repayment</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach
    {{-- Top-up dialogs --}}
    @foreach($offers as $offer)
        @can('topUp', $offer)
            @php $mineTop = (string) old('topup_offer_id') === (string) $offer->id; @endphp
            <dialog id="credit-topup-{{ $offer->id }}" @if($mineTop && $errors->any()) data-reopen @endif
                    aria-labelledby="credit-topup-title-{{ $offer->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.credit.top-up', [$store, $offer]) }}" data-submit-spinner data-loading-text="Creating offer…">
                    @csrf
                    <input type="hidden" name="topup_offer_id" value="{{ $offer->id }}">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-emerald-50/60 px-5 py-4">
                        <h3 id="credit-topup-title-{{ $offer->id }}" class="text-base font-bold tracking-tight text-slate-900">Top up this offer</h3>
                    </div>
                    <div class="space-y-4 p-5">
                        <p class="text-sm text-slate-600">{{ $offer->person_name }} still owes ₦{{ number_format((float) $offer->outstandingAmount(), 2) }}. This creates a new offer for the same person. They get a new link, accept the terms again, and an admin approves it. One person can owe at most ₦{{ number_format((float) $personLimit, 2) }} in total.</p>
                        <div>
                            <label for="topup-amount-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Amount to advance (₦)</label>
                            <input id="topup-amount-{{ $offer->id }}" name="amount" type="text" inputmode="decimal" required value="{{ $mineTop ? old('amount') : '' }}"
                                   class="mt-1.5 {{ $inputBase }} {{ $mineTop && $errors->has('amount') ? $inputErr : $inputOk }}">
                            @if($mineTop)@error('amount')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                        <div>
                            <label for="topup-commission-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Commission (%) — optional</label>
                            <input id="topup-commission-{{ $offer->id }}" name="commission_percent" type="text" inputmode="decimal" value="{{ $mineTop ? old('commission_percent') : '' }}"
                                   class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">
                            @if($mineTop)@error('commission_percent')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                        <div>
                            <label for="topup-due-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Repay by</label>
                            <input id="topup-due-{{ $offer->id }}" name="due_date" type="date" required min="{{ now(config('stores.timezone'))->addDay()->toDateString() }}" value="{{ $mineTop ? old('due_date') : '' }}"
                                   class="mt-1.5 {{ $inputBase }} {{ $mineTop && $errors->has('due_date') ? $inputErr : $inputOk }}">
                            @if($mineTop)@error('due_date')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Close</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Create top-up and send link</button>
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