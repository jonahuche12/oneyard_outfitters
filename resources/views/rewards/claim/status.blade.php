@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-3 py-6 sm:px-6 sm:py-10" data-reward-state="{{ $state }}">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- State hero --}}
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-8 text-center text-white sm:px-6 sm:py-10">
                @if ($state === 'delivered')
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300 ring-1 ring-emerald-300/30">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                    </span>
                    <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold text-emerald-300 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Delivered
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Airtime sent</h1>
                @elseif ($state === 'failed')
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-400/15 text-rose-300 ring-1 ring-rose-300/30">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/></svg>
                    </span>
                    <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-rose-400/15 px-2.5 py-1 text-[10px] font-bold text-rose-300 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/></svg>
                        Delivery issue
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">We could not send your airtime</h1>
                @elseif ($state === 'confirming')
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-400/15 text-amber-300 ring-1 ring-amber-300/30">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 px-2.5 py-1 text-[10px] font-bold text-amber-300 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg>
                        Confirming
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">We are confirming your airtime</h1>
                @else
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-indigo-400/15 text-indigo-300 ring-1 ring-indigo-300/30">
                        <svg class="h-8 w-8 animate-spin text-indigo-300 motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                    </span>
                    <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-indigo-400/15 px-2.5 py-1 text-[10px] font-bold text-indigo-300 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg>
                        In progress
                    </span>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Sending your airtime</h1>
                @endif
            </div>

            <div class="space-y-3 p-3 sm:p-5">

                {{-- Status message --}}
                @if ($state === 'delivered')
                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        </span>
                        <p class="min-w-0 text-left text-sm leading-6 text-emerald-900">
                            &#8358;{{ number_format((float) $amount, 0) }} {{ $network ? $network.' ' : '' }}airtime has been sent to {{ $maskedPhone }}.
                        </p>
                    </div>
                @elseif ($state === 'failed')
                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </span>
                        <p class="min-w-0 text-left text-sm leading-6 text-rose-900">
                            Something went wrong on our side. Our team has been told and will resend
                            &#8358;{{ number_format((float) $amount, 0) }} {{ $network ? $network.' ' : '' }}airtime to {{ $maskedPhone }}.
                            You do not need to claim again.
                        </p>
                    </div>
                @elseif ($state === 'confirming')
                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                        <p class="min-w-0 text-left text-sm leading-6 text-amber-900">
                            This is taking longer than usual. Our team is checking it and will make sure it reaches {{ $maskedPhone }}.
                            You do not need to claim again, and you can close this page.
                        </p>
                    </div>
                @else
                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/></svg>
                        </span>
                        <p class="min-w-0 text-left text-sm leading-6 text-indigo-900">
                            &#8358;{{ number_format((float) $amount, 0) }} {{ $network ? $network.' ' : '' }}airtime is on its way to {{ $maskedPhone }}.
                            This page updates by itself.
                        </p>
                    </div>
                @endif

                {{-- Reward summary --}}
                <dl class="grid gap-3">
                    @if ($state !== 'confirming')
                        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                            </span>
                            <div class="min-w-0 text-left">
                                <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Amount</dt>
                                <dd class="mt-1 break-words text-lg font-bold tabular-nums text-slate-900">&#8358;{{ number_format((float) $amount, 0) }}</dd>
                            </div>
                        </div>

                        @if ($network)
                            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg>
                                </span>
                                <div class="min-w-0 text-left">
                                    <dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Network</dt>
                                    <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $network }}</dd>
                                </div>
                            </div>
                        @endif
                    @endif

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18h3"/></svg>
                        </span>
                        <div class="min-w-0 text-left">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Recipient number</dt>
                            <dd class="mt-1 break-words text-sm font-semibold tabular-nums text-slate-900">{{ $maskedPhone }}</dd>
                        </div>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</section>
@if ($state === 'sending')
    <script>setTimeout(function () { window.location.reload(); }, 5000);</script>
@endif
@endsection