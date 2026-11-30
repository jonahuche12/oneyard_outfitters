@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
@endphp

<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('store-credit.manage.index', ['tab' => 'outstanding']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">← Owed to us</a>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $offer->person_name }}</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">{{ $offer->store->name }} · {{ $offer->person_phone }} · {{ \Illuminate\Support\Str::headline($offer->status) }}</p>
        </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lent</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ $naira($offer->amount) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">To repay</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ $naira($offer->repayable_amount) }}</p>
            @if((float) $offer->commission_amount > 0)<p class="mt-1 text-xs text-slate-500">Includes {{ $naira($offer->commission_amount) }} commission</p>@endif
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Repaid</p>
            <p class="mt-1 text-xl font-bold text-emerald-900">{{ $naira($repaid) }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Outstanding</p>
            <p class="mt-1 text-xl font-bold text-amber-900">{{ $naira($outstanding) }}</p>
            <p class="mt-1 text-xs text-amber-700">Repay by {{ $offer->due_date->format('j M Y') }}</p>
        </div>
    </section>

    @can('recordRepayment', $offer)
        <section class="rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900 shadow-sm">
            You can record a repayment for this offer on
            <a href="{{ route('stores.credit.index', $offer->store_id) }}" class="font-semibold underline">your store's credit page</a>.
        </section>
    @endcan

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Repayments</h2>
        </div>
        @if(count($ledger) === 0)
            <p class="p-6 text-sm text-slate-500">No repayments recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Method</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">Balance after</th>
                            <th class="px-4 py-3">Reference</th>
                            <th class="px-4 py-3">Recorded by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($ledger as $line)
                            @php $r = $line['repayment']; @endphp
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ $r->paid_at->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, H:i') }}</td>
                                <td class="px-4 py-3">{{ $r->method === 'cash' ? 'Cash' : 'Bank transfer' }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ $naira($r->amount) }}</td>
                                <td class="px-4 py-3 text-right">{{ $naira($line['balance_after']) }}</td>
                                <td class="px-4 py-3">{{ $r->reference ?: '—' }}@if($r->note)<p class="text-xs text-slate-500">{{ $r->note }}</p>@endif</td>
                                <td class="px-4 py-3">{{ $r->recorder?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Person and terms</h2>
        </div>
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Phone</dt><dd>{{ $offer->person_phone }}</dd></div>
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Email</dt><dd>{{ $offer->person_email ?: '—' }}</dd></div>
            @can('viewPersonalDetails', $offer)
                <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Address</dt><dd class="text-right">{{ $offer->person_address ?: '—' }}</dd></div>
            @endcan
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Bank</dt><dd>{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code ?? '—' }}@if($offer->account_last_four) ending {{ $offer->account_last_four }}@endif</dd></div>
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Terms accepted</dt><dd>{{ $offer->consent_terms_version ? 'version '.$offer->consent_terms_version.', '.$offer->consented_at?->format('j M Y, H:i') : '—' }}</dd></div>
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Created by</dt><dd>{{ $offer->creator?->name }}</dd></div>
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Approved by</dt><dd>{{ $offer->approver?->name ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4 px-4 py-3 sm:px-6"><dt class="text-slate-500">Sent by</dt><dd>{{ $offer->dispatcher?->name ?? '—' }}@if($offer->dispatch_reference) · {{ $offer->dispatch_reference }}@endif</dd></div>
        </dl>
        @if($offer->dispatch_receipt_path)
            @can('viewReceipt', $offer)
                <div class="border-t border-slate-100 px-4 py-3 sm:px-6">
                    <a href="{{ route('store-credit.manage.receipt', $offer) }}" target="_blank" rel="noopener" class="oy-btn oy-btn-secondary">View dispatch receipt</a>
                </div>
            @endcan
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">History</h2>
        </div>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach($events as $event)
                <li class="flex flex-wrap justify-between gap-2 px-4 py-3 sm:px-6">
                    <span class="font-semibold text-slate-800">{{ \Illuminate\Support\Str::headline($event->event_type) }}</span>
                    <span class="text-slate-500">{{ $event->actor?->name ?? 'The person' }} · {{ $event->created_at->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, H:i') }}</span>
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
