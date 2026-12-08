@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $tz = config('stores.timezone', 'Africa/Lagos');
@endphp

<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('store-credit.manage.index', ['tab' => 'outstanding']) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Owed to us
            </a>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                    Credit ledger
                </span>
                <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[11px] font-bold text-cyan-300 sm:text-xs">{{ $offer->store->name }}</span>
                <span class="rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-bold text-slate-200 sm:text-xs">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
            </div>

            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $offer->person_name }}</h1>
            <p class="mt-1 break-words text-xs text-slate-400 sm:text-sm">{{ $offer->store->name }} · {{ $offer->person_phone }} · {{ \Illuminate\Support\Str::headline($offer->status) }}</p>
        </div>
    </section>

    {{-- Key figures --}}
    <section aria-label="Credit figures" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <article class="min-w-0 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Lent</p>
                    <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-indigo-950 sm:text-xl">{{ $naira($offer->amount) }}</p>
                </div>
                <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-violet-700">To repay</p>
                    <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-violet-950 sm:text-xl">{{ $naira($offer->repayable_amount) }}</p>
                </div>
                <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
                </span>
            </div>
            @if((float) $offer->commission_amount > 0)<p class="mt-2 text-xs text-slate-500">Includes {{ $naira($offer->commission_amount) }} commission</p>@endif
        </article>

        <article class="min-w-0 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Repaid</p>
                    <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950 sm:text-xl">{{ $naira($repaid) }}</p>
                </div>
                <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                </span>
            </div>
        </article>

        <article class="min-w-0 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Outstanding</p>
                    <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-amber-950 sm:text-xl">{{ $naira($outstanding) }}</p>
                </div>
                <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xs text-amber-700">Repay by {{ $offer->due_date->format('j M Y') }}</p>
        </article>
    </section>

    {{-- Repayment notice --}}
    @can('recordRepayment', $offer)
        <section class="flex items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900 shadow-sm">
            <span class="mt-0.5 shrink-0 text-indigo-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
            </span>
            <p class="min-w-0">
                You can record a repayment for this offer on
                <a href="{{ route('stores.credit.index', $offer->store_id) }}" class="font-semibold underline">your store's credit page</a>.
            </p>
        </section>
    @endcan

    {{-- Repayments --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Repayments</h2>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ count($ledger) }}</span>
        </div>

        @if(count($ledger) === 0)
            <div class="p-3 sm:p-5">
                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700">No repayments recorded yet</p>
                </div>
            </div>
        @else
            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($ledger as $line)
                        @php $r = $line['repayment']; @endphp
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 text-sm font-semibold text-slate-900">{{ $r->paid_at->timezone($tz)->format('j M Y, H:i') }}</p>
                                <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $r->method === 'cash' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-blue-50 text-blue-700 ring-blue-200' }}">{{ $r->method === 'cash' ? 'Cash' : 'Bank transfer' }}</span>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Amount</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-900">{{ $naira($r->amount) }}</p>
                                </div>
                                <div class="rounded-lg border border-amber-100 bg-amber-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Balance after</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-amber-900">{{ $naira($line['balance_after']) }}</p>
                                </div>
                            </div>

                            <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Reference</span>
                                    <span class="min-w-0 break-words text-right font-medium text-slate-800">
                                        {{ $r->reference ?: '—' }}
                                        @if($r->note)<span class="mt-0.5 block font-normal text-slate-500">{{ $r->note }}</span>@endif
                                    </span>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <span class="text-slate-500">Recorded by</span>
                                    <span class="min-w-0 break-words text-right font-medium text-slate-800">{{ $r->recorder?->name }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Date</th>
                                <th scope="col" class="px-4 py-3">Method</th>
                                <th scope="col" class="px-4 py-3 text-right text-emerald-700">Amount</th>
                                <th scope="col" class="px-4 py-3 text-right text-amber-700">Balance after</th>
                                <th scope="col" class="px-4 py-3">Reference</th>
                                <th scope="col" class="px-4 py-3">Recorded by</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($ledger as $line)
                                @php $r = $line['repayment']; @endphp
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $r->paid_at->timezone($tz)->format('j M Y, H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $r->method === 'cash' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-blue-50 text-blue-700 ring-blue-200' }}">{{ $r->method === 'cash' ? 'Cash' : 'Bank transfer' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($r->amount) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-amber-800">{{ $naira($line['balance_after']) }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $r->reference ?: '—' }}@if($r->note)<p class="text-xs text-slate-500">{{ $r->note }}</p>@endif</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $r->recorder?->name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>

    {{-- Person and terms --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            </span>
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Person and terms</h2>
        </div>

        <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5">
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h14v18H5zM8 7h8M8 11h8"/><path d="M8 15h3"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Phone</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->person_phone }}</dd></div>
            </div>

            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Email</dt><dd class="mt-1 break-all text-sm font-semibold text-slate-900">{{ $offer->person_email ?: '—' }}</dd></div>
            </div>

            @can('viewPersonalDetails', $offer)
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:col-span-2 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Address</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->person_address ?: '—' }}</dd></div>
                </div>
            @endcan

            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-cyan-100 bg-cyan-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V10M19 21V10M9 21V10M15 21V10"/><path d="m3 10 9-6 9 6"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-cyan-700">Bank</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code ?? '—' }}@if($offer->account_last_four) ending {{ $offer->account_last_four }}@endif</dd></div>
            </div>

            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Terms accepted</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->consent_terms_version ? 'version '.$offer->consent_terms_version.', '.$offer->consented_at?->format('j M Y, H:i') : '—' }}</dd></div>
            </div>

            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Created by</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->creator?->name }}</dd></div>
            </div>

            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Approved by</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->approver?->name ?? '—' }}</dd></div>
            </div>

            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Sent by</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $offer->dispatcher?->name ?? '—' }}@if($offer->dispatch_reference) · {{ $offer->dispatch_reference }}@endif</dd></div>
            </div>
        </dl>

        @if($offer->dispatch_receipt_path)
            @can('viewReceipt', $offer)
                <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:px-6">
                    <a href="{{ route('store-credit.manage.receipt', $offer) }}" target="_blank" rel="noopener" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">View dispatch receipt</a>
                </div>
            @endcan
        @endif
    </section>

    {{-- History --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
            </span>
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">History</h2>
        </div>

        <ul class="space-y-0 p-4 sm:p-6">
            @foreach($events as $event)
                <li class="relative flex gap-3 pb-5 last:pb-0">
                    @unless($loop->last)
                        <span class="absolute left-[7px] top-4 h-full w-px bg-slate-200" aria-hidden="true"></span>
                    @endunless
                    <span class="relative mt-1 h-4 w-4 shrink-0 rounded-full border-2 border-indigo-400 bg-white" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-sm font-semibold text-slate-800">{{ \Illuminate\Support\Str::headline($event->event_type) }}</p>
                        <p class="mt-0.5 break-words text-xs text-slate-500">{{ $event->actor?->name ?? 'The person' }} · {{ $event->created_at->timezone($tz)->format('j M Y, H:i') }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection