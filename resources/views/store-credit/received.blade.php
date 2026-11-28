@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-xl px-6 py-20">
        @if(session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <h1 class="text-2xl font-semibold text-slate-950">
                {{ $offer->status === \App\Models\StoreCreditOffer::STATUS_APPROVED ? 'Your offer has been approved' : 'We have your details' }}
            </h1>
            <p class="mt-3 text-base leading-7 text-slate-600">
                @if($offer->status === \App\Models\StoreCreditOffer::STATUS_APPROVED)
                    {{ $store->name }} has approved your credit of ₦{{ number_format((float) $offer->amount, 2) }}. We will send it to your account shortly.
                @else
                    {{ $store->name }} will review your submission. You do not need to do anything else for now.
                @endif
            </p>

            <dl class="mt-6 divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm">
                <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Total to repay</dt><dd class="font-semibold text-slate-950">₦{{ number_format((float) $offer->repayable_amount, 2) }}</dd></div>
                <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Repay by</dt><dd class="font-semibold text-slate-950">{{ $offer->due_date->format('j F Y') }}</dd></div>
                <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Paying into</dt><dd class="font-semibold text-slate-950">{{ $bankName ?? 'Your bank' }} ending {{ $offer->account_last_four }}</dd></div>
                <div class="flex justify-between px-4 py-3"><dt class="text-slate-500">Terms accepted</dt><dd class="font-semibold text-slate-950">Version {{ $offer->consent_terms_version }}</dd></div>
            </dl>
        </div>
    </div>
</section>
@endsection
