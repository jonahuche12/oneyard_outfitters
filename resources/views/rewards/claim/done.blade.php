@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-3 py-6 sm:px-6 sm:py-10">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Success hero --}}
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-8 text-center text-white sm:px-6 sm:py-10">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300 ring-1 ring-emerald-300/30">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                </span>
                <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold text-emerald-300 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7"/><path d="M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7Zm0 0h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7Z"/></svg>
                    Success
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Reward claimed</h1>
                <p class="mt-2 text-xs text-slate-300 sm:text-sm">
                    &#8358;{{ number_format((float) $amount, 0) }} {{ $network }} airtime will be sent to {{ $maskedPhone }} shortly.
                </p>
            </div>

            {{-- Reward summary --}}
            <dl class="grid gap-3 p-3 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                    </span>
                    <div class="min-w-0 text-left">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Amount</dt>
                        <dd class="mt-1 break-words text-lg font-bold tabular-nums text-slate-900">&#8358;{{ number_format((float) $amount, 0) }}</dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg>
                    </span>
                    <div class="min-w-0 text-left">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Network</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $network }}</dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18h3"/></svg>
                    </span>
                    <div class="min-w-0 text-left">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Sending to</dt>
                        <dd class="mt-1 break-words text-sm font-semibold tabular-nums text-slate-900">{{ $maskedPhone }}</dd>
                    </div>
                </div>

                <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <p class="text-left text-xs leading-relaxed text-amber-900">Your airtime will be sent shortly.</p>
                </div>
            </dl>
        </div>
    </div>
</section>
@endsection