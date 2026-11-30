@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusStyle = [
        'open' => 'bg-amber-100 text-amber-800',
        'settled' => 'bg-emerald-100 text-emerald-800',
        'cancelled' => 'bg-slate-100 text-slate-700',
    ];
    $field = 'mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">← {{ $store->name }}</a>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store debts</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">Money this store owes to others. Payments are made from outside the store's cash and never change the daily cash count.</p>
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open debts</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ $openCount }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Total still owed</p>
            <p class="mt-1 text-xl font-bold text-amber-900">{{ $naira($totalOutstanding) }}</p>
        </div>
    </section>

    @can('create', [\App\Models\StoreDebt::class, $store])
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Record a debt</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Bank details are optional; if you give an account number, also give the bank and account name.</p>
        </div>

        <form method="POST" action="{{ route('stores.debts.store', $store) }}" data-submit-spinner data-loading-text="Saving…" class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">
            @csrf

            @foreach([
                ['creditor_name', 'Name or nickname', 'text'],
                ['creditor_phone', 'Phone number', 'tel'],
                ['amount', 'Amount owed (₦)', 'text'],
                ['due_date', 'Due date — optional', 'date'],
            ] as [$name, $label, $type])
                <div>
                    <label for="debt-{{ $name }}" class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
                    <input id="debt-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="off"
                           @if($name === 'amount') inputmode="decimal" @endif
                           value="{{ old($name) }}" class="{{ $field }} @error($name) border-red-400 @enderror">
                    @error($name)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div class="sm:col-span-2">
                <label for="debt-description" class="block text-sm font-semibold text-slate-700">What it is for — optional</label>
                <textarea id="debt-description" name="description" rows="2" maxlength="2000" class="{{ $field }}">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="debt-bank_code" class="block text-sm font-semibold text-slate-700">Bank — optional</label>
                <select id="debt-bank_code" name="bank_code" class="{{ $field }}">
                    <option value="">No bank details</option>
                    @foreach($banks as $code => $name)
                        <option value="{{ $code }}" @selected(old('bank_code') === (string) $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('bank_code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="debt-account_name" class="block text-sm font-semibold text-slate-700">Account name — optional</label>
                <input id="debt-account_name" name="account_name" type="text" autocomplete="off" value="{{ old('account_name') }}" class="{{ $field }}">
                @error('account_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="debt-account_number" class="block text-sm font-semibold text-slate-700">Account number — optional</label>
                <input id="debt-account_number" name="account_number" type="text" inputmode="numeric" maxlength="10" autocomplete="off" class="{{ $field }}">
                @error('account_number')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record debt</button>
            </div>
        </form>
    </section>
    @endcan

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Debts</h2>
        </div>

        @if($debts->isEmpty())
            <p class="p-6 text-sm text-slate-500">No debts recorded.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Owed to</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Still owed</th>
                            <th class="px-4 py-3">Due</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($debts as $debt)
                            @php
                                $paid = '0.00';
                                foreach ($debt->payments as $p) { $paid = bcadd($paid, number_format((float) $p->amount, 2, '.', ''), 2); }
                                $left = bcsub(number_format((float) $debt->amount, 2, '.', ''), $paid, 2);
                            @endphp
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $debt->creditor_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $debt->creditor_phone }}</p>
                                    @if($debt->description)<p class="mt-1 text-xs text-slate-600">{{ $debt->description }}</p>@endif
                                    @if($debt->account_last_four)
                                        <p class="mt-1 text-xs text-slate-500">{{ config('banks.'.$debt->bank_code) ?? $debt->bank_code }} ending {{ $debt->account_last_four }} ({{ $debt->account_name }})</p>
                                    @endif
                                    @if($debt->payments->isNotEmpty())
                                        <details class="mt-1 text-xs text-slate-600">
                                            <summary class="cursor-pointer font-semibold text-indigo-700">Payments ({{ $debt->payments->count() }})</summary>
                                            <ul class="mt-1 space-y-1">
                                                @foreach($debt->payments as $p)
                                                    <li>
                                                        {{ $naira($p->amount) }} · {{ $p->paid_at->format('j M Y') }} · {{ $p->recorder?->name }}
                                                        @if($p->reference) · {{ $p->reference }}@endif
                                                        @if($p->receipt_path)
                                                            · <a href="{{ route('stores.debts.receipt', [$store, $debt, $p]) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-700 underline">Receipt</a>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif
                                    @if($debt->status === 'cancelled' && $debt->cancellation_reason)
                                        <p class="mt-1 text-xs text-slate-500">Cancelled: {{ $debt->cancellation_reason }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $naira($debt->amount) }}</td>
                                <td class="px-4 py-3 text-right">{{ $naira($paid) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $naira($debt->status === 'open' ? $left : 0) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $debt->due_date?->format('j M Y') ?? '—' }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusStyle[$debt->status] ?? 'bg-slate-100 text-slate-700' }}">{{ \Illuminate\Support\Str::headline($debt->status) }}</span></td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @can('recordPayment', $debt)
                                            <button type="button" data-open-dialog="debt-pay-{{ $debt->id }}" class="oy-btn oy-btn-primary">Record payment</button>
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
            <div class="border-t border-slate-100 px-4 py-3">{{ $debts->links() }}</div>
        @endif
    </section>

    @foreach($debts as $debt)
        @can('recordPayment', $debt)
            @php $mine = (string) old('debt_id') === (string) $debt->id && old('_dialog') === 'pay'; @endphp
            <dialog id="debt-pay-{{ $debt->id }}" @if($mine && $errors->any()) data-reopen-debt @endif class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('stores.debts.pay', [$store, $debt]) }}" enctype="multipart/form-data" data-submit-spinner data-loading-text="Recording…">
                    @csrf
                    <input type="hidden" name="debt_id" value="{{ $debt->id }}">
                    <input type="hidden" name="_dialog" value="pay">
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-slate-900">Record a payment</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $debt->creditor_name }} is still owed {{ $naira($debt->outstandingAmount()) }}. This money comes from outside the store's cash.
                        </p>

                        <label for="debt-pay-amount-{{ $debt->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Amount paid (₦)</label>
                        <input id="debt-pay-amount-{{ $debt->id }}" name="amount" type="text" inputmode="decimal" required value="{{ $mine ? old('amount') : '' }}" class="{{ $field }}">
                        @if($mine)@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endif

                        <label for="debt-pay-reference-{{ $debt->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Reference — optional</label>
                        <input id="debt-pay-reference-{{ $debt->id }}" name="reference" type="text" maxlength="100" value="{{ $mine ? old('reference') : '' }}" class="{{ $field }}">

                        <label for="debt-pay-note-{{ $debt->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Note — optional</label>
                        <textarea id="debt-pay-note-{{ $debt->id }}" name="note" rows="2" maxlength="500" class="{{ $field }}">{{ $mine ? old('note') : '' }}</textarea>

                        <label for="debt-pay-receipt-{{ $debt->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Receipt — optional (JPG, PNG or WebP, up to 5 MB)</label>
                        <input id="debt-pay-receipt-{{ $debt->id }}" name="receipt" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm text-slate-700">
                        @if($mine)@error('receipt')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Close</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record payment</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('cancel', $debt)
            @if($debt->payments->isEmpty())
                @php $mineCancel = (string) old('debt_id') === (string) $debt->id && old('_dialog') === 'cancel'; @endphp
                <dialog id="debt-cancel-{{ $debt->id }}" @if($mineCancel && $errors->any()) data-reopen-debt @endif class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                    <form method="POST" action="{{ route('stores.debts.cancel', [$store, $debt]) }}" data-submit-spinner data-loading-text="Cancelling…">
                        @csrf
                        <input type="hidden" name="debt_id" value="{{ $debt->id }}">
                        <input type="hidden" name="_dialog" value="cancel">
                        <div class="p-5">
                            <h3 class="text-lg font-bold text-slate-900">Cancel this debt?</h3>
                            <p class="mt-1 text-sm text-slate-600">Only a debt nobody has paid towards can be cancelled. Use this for entries made by mistake.</p>
                            <label for="debt-cancel-reason-{{ $debt->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                            <textarea id="debt-cancel-reason-{{ $debt->id }}" name="reason" rows="3" required minlength="10" maxlength="500" class="{{ $field }}">{{ $mineCancel ? old('reason') : '' }}</textarea>
                            @if($mineCancel)@error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endif
                        </div>
                        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                            <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Keep debt</button>
                            <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Cancel debt</button>
                        </div>
                    </form>
                </dialog>
            @endif
        @endcan
    @endforeach
</div>
@endsection
