@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $tabs = ['action' => 'Needs action', 'dispatched' => 'Dispatched', 'all' => 'All'];
    $statusStyle = [
        'submitted' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-blue-100 text-blue-800',
        'dispatched' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-slate-100 text-slate-700',
        'expired' => 'bg-slate-100 text-slate-700',
        'settled' => 'bg-emerald-100 text-emerald-800',
        'awaiting_person' => 'bg-slate-100 text-slate-700',
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Store credit approvals</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">Approve offers people have confirmed, send the money, then record the dispatch with proof.</p>
        </div>
        <nav class="flex gap-1 overflow-x-auto border-t border-slate-100 bg-slate-50 px-3 py-2" aria-label="Offer tabs">
            @foreach($tabs as $key => $label)
                <a href="{{ route('store-credit.manage.index', ['tab' => $key]) }}"
                   class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold {{ $tab === $key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }} <span class="ml-1 text-xs opacity-80">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if($offers->isEmpty())
            <p class="p-6 text-sm text-slate-500">Nothing here.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Store</th>
                            <th class="px-4 py-3">Person</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">To repay</th>
                            <th class="px-4 py-3">Repay by</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($offers as $offer)
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $offer->store->name }}</p>
                                    <p class="text-xs text-slate-500">By {{ $offer->creator?->name }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $offer->person_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $offer->person_phone }}</p>
                                    @if($offer->submitted_at)
                                        <details class="mt-1 text-xs text-slate-600">
                                            <summary class="cursor-pointer font-semibold text-indigo-700">Details</summary>
                                            <dl class="mt-1 space-y-0.5">
                                                <div><dt class="inline text-slate-500">Email:</dt> <dd class="inline">{{ $offer->person_email }}</dd></div>
                                                <div><dt class="inline text-slate-500">Address:</dt> <dd class="inline">{{ $offer->person_address }}</dd></div>
                                                <div><dt class="inline text-slate-500">Bank:</dt> <dd class="inline">{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code }} ending {{ $offer->account_last_four }}</dd></div>
                                                <div><dt class="inline text-slate-500">Account name:</dt> <dd class="inline">{{ $offer->account_name }}</dd></div>
                                                <div><dt class="inline text-slate-500">Terms:</dt> <dd class="inline">version {{ $offer->consent_terms_version }}, accepted {{ $offer->consented_at?->format('j M Y, H:i') }}</dd></div>
                                            </dl>
                                        </details>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $naira($offer->amount) }}</td>
                                <td class="px-4 py-3 text-right">{{ $naira($offer->repayable_amount) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $offer->due_date->format('j M Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusStyle[$offer->status] ?? 'bg-slate-100 text-slate-700' }}">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
                                    @if($offer->approver)<p class="mt-1 text-xs text-slate-500">Approved by {{ $offer->approver->name }}</p>@endif
                                    @if($offer->dispatcher)<p class="text-xs text-slate-500">Sent by {{ $offer->dispatcher->name }}@if($offer->dispatch_reference) · {{ $offer->dispatch_reference }}@endif</p>@endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @can('approve', $offer)
                                            <button type="button" data-open-dialog="credit-approve-{{ $offer->id }}" class="oy-btn oy-btn-primary">Approve</button>
                                        @endcan
                                        @can('reject', $offer)
                                            <button type="button" data-open-dialog="credit-reject-{{ $offer->id }}" class="oy-btn oy-btn-secondary">Reject</button>
                                        @endcan
                                        @can('dispatch', $offer)
                                            <button type="button" data-open-dialog="credit-dispatch-{{ $offer->id }}" class="oy-btn oy-btn-primary">Dispatch</button>
                                        @endcan
                                        @if($offer->dispatch_receipt_path)
                                            @can('viewReceipt', $offer)
                                                <a href="{{ route('store-credit.manage.receipt', $offer) }}" target="_blank" rel="noopener" class="oy-btn oy-btn-secondary">Receipt</a>
                                            @endcan
                                        @endif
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
        @can('approve', $offer)
            <dialog id="credit-approve-{{ $offer->id }}" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('store-credit.manage.approve', $offer) }}" data-submit-spinner data-loading-text="Approving…">
                    @csrf
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-slate-900">Approve this offer?</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $offer->person_name }} at {{ $offer->store->name }} will be approved for {{ $naira($offer->amount) }}
                            (to repay {{ $naira($offer->repayable_amount) }} by {{ $offer->due_date->format('j F Y') }}). The limits are checked again when you confirm.
                        </p>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Not yet</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Approve</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('reject', $offer)
            <dialog id="credit-reject-{{ $offer->id }}" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('store-credit.manage.reject', $offer) }}" data-submit-spinner data-loading-text="Rejecting…">
                    @csrf
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-slate-900">Reject this offer?</h3>
                        <p class="mt-1 text-sm text-slate-600">The link for {{ $offer->person_name }} will stop working.</p>
                        <label for="reject-reason-{{ $offer->id }}" class="mt-4 block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                        <textarea id="reject-reason-{{ $offer->id }}" name="reason" rows="3" required minlength="10" maxlength="500"
                                  class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Keep it</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Reject offer</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('dispatch', $offer)
            <dialog id="credit-dispatch-{{ $offer->id }}" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('store-credit.manage.dispatch', $offer) }}" enctype="multipart/form-data" data-submit-spinner data-loading-text="Saving…">
                    @csrf
                    <div class="space-y-4 p-5">
                        <h3 class="text-lg font-bold text-slate-900">Record the dispatch</h3>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-slate-800">
                            <p class="font-semibold">Send {{ $naira($offer->amount) }} to:</p>
                            <p class="mt-1">{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code }}</p>
                            <p>{{ $offer->account_name }}</p>
                            <p class="font-mono text-base font-bold tracking-wider">{{ $offer->account_number }}</p>
                        </div>
                        <p class="text-xs text-slate-500">Send the money first, then upload proof of the transfer. This does not touch the store's cash.</p>

                        <div>
                            <label for="dispatch-reference-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Transfer reference</label>
                            <input id="dispatch-reference-{{ $offer->id }}" name="dispatch_reference" type="text" required minlength="3" maxlength="100" autocomplete="off"
                                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="dispatch-receipt-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Receipt image (JPG, PNG or WebP, up to 5 MB)</label>
                            <input id="dispatch-receipt-{{ $offer->id }}" name="receipt" type="file" required accept="image/jpeg,image/png,image/webp"
                                   class="mt-1 block w-full text-sm text-slate-700">
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record dispatch</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach
</div>
@endsection
