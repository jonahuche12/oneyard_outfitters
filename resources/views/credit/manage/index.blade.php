@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $tabs = ['action' => 'Needs action', 'outstanding' => 'Owed to us', 'dispatched' => 'Dispatched', 'all' => 'All'];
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

    @if($tab === 'outstanding')
        @php $totals = $register['totals']; @endphp

        <section class="grid gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Owed to us</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $naira($totals['outstanding']) }}</p>
            </div>
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-red-700">Overdue</p>
                <p class="mt-1 text-xl font-bold text-red-900">{{ $naira($totals['overdue_amount']) }}</p>
                <p class="mt-1 text-xs text-red-700">{{ $totals['overdue_offers'] }} {{ \Illuminate\Support\Str::plural('offer', $totals['overdue_offers']) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">People</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $totals['people'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open offers</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $totals['offers'] }}</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <form method="GET" action="{{ route('store-credit.manage.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-4">
                <input type="hidden" name="tab" value="outstanding">
                <div>
                    <label for="reg-q" class="block text-xs font-semibold text-slate-600">Name or phone</label>
                    <input id="reg-q" name="q" type="text" value="{{ $filters['q'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="reg-store" class="block text-xs font-semibold text-slate-600">Store</label>
                    <select id="reg-store" name="store_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All stores</option>
                        @foreach($stores as $s)
                            <option value="{{ $s->id }}" @selected((string) $filters['store_id'] === (string) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-end gap-2 pb-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="overdue" value="1" @checked($filters['overdue_only']) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Overdue only
                </label>
                <div class="flex items-end gap-2">
                    <button type="submit" class="oy-btn oy-btn-primary">Filter</button>
                    <a href="{{ route('store-credit.manage.index', ['tab' => 'outstanding']) }}" class="oy-btn oy-btn-secondary">Clear</a>
                </div>
            </form>

            @if($register['rows']->isEmpty())
                <p class="p-6 text-sm text-slate-500">Nobody owes the stores any cash credit right now.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Person</th>
                                <th class="px-4 py-3">Store</th>
                                <th class="px-4 py-3 text-right">To repay</th>
                                <th class="px-4 py-3 text-right">Repaid</th>
                                <th class="px-4 py-3 text-right">Outstanding</th>
                                <th class="px-4 py-3">Repay by</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($register['rows'] as $row)
                                @php $o = $row['offer']; @endphp
                                <tr class="align-top">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('store-credit.manage.show', $o) }}" class="font-semibold text-indigo-700 hover:underline">{{ $o->person_name }}</a>
                                        <p class="text-xs text-slate-500">{{ $o->person_phone }}</p>
                                    </td>
                                    <td class="px-4 py-3">{{ $row['store_name'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $naira($o->repayable_amount) }}</td>
                                    <td class="px-4 py-3 text-right">{{ $naira($row['repaid']) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ $naira($row['outstanding']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        {{ $o->due_date->format('j M Y') }}
                                        @if($row['overdue'])
                                            <p class="text-xs font-semibold text-red-700">{{ $row['days_overdue'] }} {{ \Illuminate\Support\Str::plural('day', $row['days_overdue']) }} overdue</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <a href="{{ route('store-credit.manage.show', $o) }}" class="oy-btn oy-btn-secondary">Ledger</a>
                                            @can('viewStore', [\App\Models\StoreCreditOffer::class, $o->store])
                                                <a href="{{ route('stores.credit.index', $o->store_id) }}" class="oy-btn oy-btn-secondary">Store page</a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
                    Repayments are recorded by the store's coordinator or assistant on the store's credit page, so the store's cash and bank balance stay correct.
                </p>
            @endif
        </section>
    @else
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
                                                @can('viewPersonalDetails', $offer)<div><dt class="inline text-slate-500">Address:</dt> <dd class="inline">{{ $offer->person_address }}</dd></div>@endcan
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
    @endif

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
