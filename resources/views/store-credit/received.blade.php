@extends('layouts.public')

@section('content')
@php
    $isApproved = $offer->status === \App\Models\StoreCreditOffer::STATUS_APPROVED;
@endphp

<section class="bg-slate-50">
    <div class="mx-auto max-w-2xl space-y-4 px-3 py-6 sm:space-y-5 sm:px-6 sm:py-14">

        {{-- Feedback --}}
        @if(session('status'))
            <div role="status" class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>
                <span class="min-w-0 break-words">{{ session('status') }}</span>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Identity and status --}}
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-6 text-white sm:px-6 sm:py-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                        <span class="truncate">{{ $store->name }}</span>
                    </span>
                </div>

                <div class="mt-4 flex items-start gap-3 sm:gap-4">
                    @if($isApproved)
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-400/15 text-emerald-300 ring-1 ring-emerald-300/30">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                        </span>
                    @else
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-400/15 text-amber-300 ring-1 ring-amber-300/30">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                    @endif

                    <div class="min-w-0">
                        <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">
                            {{ $isApproved ? 'Your offer has been approved' : 'We have your details' }}
                        </h1>
                        <p class="mt-2 text-sm leading-6 text-slate-300 sm:text-base sm:leading-7">
                            @if($isApproved)
                                {{ $store->name }} has approved your credit of ₦{{ number_format((float) $offer->amount, 2) }}. We will send it to your account shortly.
                            @else
                                {{ $store->name }} will review your submission. You do not need to do anything else for now.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Approved amount highlight --}}
            @if($isApproved)
                <div class="border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-emerald-50 px-4 py-4 sm:px-6 sm:py-5">
                    <div class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Approved credit</p>
                            <p class="mt-0.5 break-words text-xl font-bold tabular-nums tracking-tight text-emerald-950 sm:text-2xl">₦{{ number_format((float) $offer->amount, 2) }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Offer details --}}
            <div class="px-4 py-4 sm:px-6 sm:py-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 3h14v18H5zM8 7h8M8 11h8M8 15h4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 sm:text-lg">Offer details</h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Repayment, payout and terms for this offer</p>
                    </div>
                </div>

                <dl class="mt-4 grid gap-3 sm:grid-cols-2 sm:gap-4">
                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-rose-100 bg-rose-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                        </span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Total to repay</dt>
                            <dd class="mt-1 break-words text-sm font-semibold tabular-nums text-slate-900">₦{{ number_format((float) $offer->repayable_amount, 2) }}</dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18"/></svg>
                        </span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Repay by</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->due_date->format('j F Y') }}</dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                        </span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Paying into</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $bankName ?? 'Your bank' }} ending {{ $offer->account_last_four }}</dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Terms accepted</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">Version {{ $offer->consent_terms_version }}</dd>
                        </div>
                    </div>
                </dl>
            </div>
        </section>
    </div>
</section>
@endsection