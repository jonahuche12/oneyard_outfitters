@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">← {{ $store->name }}</a>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store credit</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">Offer cash credit to a person and track it until it is repaid.</p>
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Credit limit</p>
            <p class="mt-1 text-xl font-bold text-slate-900">₦{{ number_format((float) $cap, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Credit out now</p>
            <p class="mt-1 text-xl font-bold text-slate-900">₦{{ number_format((float) $capUsed, 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">Unpaid sale balances plus cash credit not yet repaid.</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Room left</p>
            <p class="mt-1 text-xl font-bold text-emerald-900">₦{{ number_format((float) $capRoom, 2) }}</p>
        </div>
    </section>

    @can('create', [\App\Models\StoreCreditOffer::class, $store])
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">New credit offer</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                The person receives a link by email to confirm their details and accept the terms. One person can owe at most
                ₦{{ number_format((float) $personLimit, 2) }} in total across all stores.
            </p>
        </div>

        <form method="POST" action="{{ route('stores.credit.store', $store) }}" data-submit-spinner data-loading-text="Creating offer…" class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">
            @csrf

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
                <div>
                    <label for="credit-{{ $name }}" class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
                    <input id="credit-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}"
                           @if(in_array($name, ['amount', 'commission_percent'])) inputmode="decimal" @endif
                           value="{{ old($name) }}"
                           class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 @error($name) border-red-400 @enderror">
                    @error($name)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="credit-due_date" class="block text-sm font-semibold text-slate-700">Repay by</label>
                <input id="credit-due_date" name="due_date" type="date"
                       min="{{ now(config('stores.timezone'))->addDay()->toDateString() }}"
                       value="{{ old('due_date') }}"
                       class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 @error('due_date') border-red-400 @enderror">
                @error('due_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Create offer and send link</button>
            </div>
        </form>
    </section>
    @endcan

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Offers</h2>
        </div>

        @if($offers->isEmpty())
            <p class="p-6 text-sm text-slate-500">No credit offers yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Person</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">To repay</th>
                            <th class="px-4 py-3">Repay by</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Created by</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($offers as $offer)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $offer->person_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $offer->person_phone }}</p>
                                </td>
                                <td class="px-4 py-3 text-right">₦{{ number_format((float) $offer->amount, 2) }}</td>
                                <td class="px-4 py-3 text-right">₦{{ number_format((float) $offer->repayable_amount, 2) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $offer->due_date->format('j M Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
                                    @if($offer->status === \App\Models\StoreCreditOffer::STATUS_DISPATCHED)
                                        <p class="mt-1 text-xs text-slate-500">Outstanding: ₦{{ number_format((float) $offer->outstandingAmount(), 2) }}</p>
                                    @endif
                                    @if($offer->status === \App\Models\StoreCreditOffer::STATUS_AWAITING_PERSON && $offer->token_expires_at?->isPast())
                                        <p class="mt-1 text-xs text-amber-700">Link expired</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $offer->creator?->name }}</td>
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

            <div class="border-t border-slate-100 px-4 py-3">{{ $offers->links() }}</div>
        @endif
    </section>

    @foreach($offers as $offer)
        @can('cancel', $offer)
            @php $mineCancel = (string) old('offer_id') === (string) $offer->id; @endphp
            <dialog id="credit-cancel-{{ $offer->id }}" @if($mineCancel && $errors->any()) data-reopen @endif class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.credit.cancel', [$store, $offer]) }}" data-submit-spinner data-loading-text="Cancelling…">
                    @csrf
                    <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-slate-900">Cancel this offer?</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            The offer to {{ $offer->person_name }} (₦{{ number_format((float) $offer->amount, 2) }}) will be closed and the link will stop working.
                        </p>
                        <label for="cancel-reason-{{ $offer->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                        <textarea id="cancel-reason-{{ $offer->id }}" name="reason" rows="3" required minlength="10" maxlength="500"
                                  class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ $mineCancel ? old('reason') : '' }}</textarea>
                        @if($mineCancel)@error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Keep offer</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Cancel offer</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach

    @foreach($offers as $offer)
        @can('recordRepayment', $offer)
            @php $mine = (string) old('offer_id') === (string) $offer->id; @endphp
            <dialog id="credit-repay-{{ $offer->id }}" @if($mine && $errors->any()) data-reopen @endif class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.credit.repay', [$store, $offer]) }}" data-submit-spinner data-loading-text="Recording…">
                    @csrf
                    <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-slate-900">Record a repayment</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $offer->person_name }} still owes ₦{{ number_format((float) $offer->outstandingAmount(), 2) }}.
                            The money is added to today's cash or bank balance.
                        </p>

                        <label for="repay-amount-{{ $offer->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Amount received (₦)</label>
                        <input id="repay-amount-{{ $offer->id }}" name="amount" type="text" inputmode="decimal" required
                               value="{{ $mine ? old('amount') : '' }}"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @if($mine)@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endif

                        <label for="repay-method-{{ $offer->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Received as</label>
                        <select id="repay-method-{{ $offer->id }}" name="method" required
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="cash" @selected($mine && old('method') === 'cash')>Cash</option>
                            <option value="bank" @selected($mine && old('method') === 'bank')>Bank transfer</option>
                        </select>
                        @if($mine)@error('method')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endif

                        <label for="repay-reference-{{ $offer->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Reference — optional</label>
                        <input id="repay-reference-{{ $offer->id }}" name="reference" type="text" maxlength="100"
                               value="{{ $mine ? old('reference') : '' }}"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <label for="repay-note-{{ $offer->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Note — optional</label>
                        <textarea id="repay-note-{{ $offer->id }}" name="note" rows="2" maxlength="500"
                                  class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ $mine ? old('note') : '' }}</textarea>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Close</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record repayment</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach
</div>
@endsection
