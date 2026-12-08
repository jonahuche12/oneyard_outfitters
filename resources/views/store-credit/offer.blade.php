@extends('layouts.public')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);

    // Shared input styling (Design Standard v1).
    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:outline-none focus:ring-1 sm:text-sm';
    $inputOk   = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $inputErr  = 'border-red-300 focus:border-red-500 focus:ring-red-500';
@endphp

<div class="bg-slate-50">
    <div class="mx-auto max-w-3xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">

        {{-- Page identity --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-6 text-white sm:px-6 sm:py-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h2l2.2 11h9.5l2-7H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg>
                        Store credit offer
                    </span>
                    <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[11px] font-bold text-cyan-300 sm:text-xs">{{ $store->name }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 px-2.5 py-1 text-[11px] font-bold text-amber-300 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Expires {{ $offer->token_expires_at->format('j F Y') }}
                    </span>
                </div>

                <h1 class="mt-4 break-words text-2xl font-bold tracking-tight sm:text-3xl">Your store credit offer</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base sm:leading-7">
                    Hello {{ $offer->person_name }}. With store credit, you take goods from {{ $store->name }} now and pay for them later.
                    Please check the offer below, confirm your details, and accept the terms.
                    This link is personal to you and expires on {{ $offer->token_expires_at->format('j F Y') }}.
                </p>
            </div>
        </section>

        {{-- Offer-level error --}}
        @if($errors->has('offer'))
            <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                <p class="min-w-0 break-words">{{ $errors->first('offer') }}</p>
            </div>
        @endif

        {{-- Offer summary --}}
        <section aria-label="Offer summary" class="grid grid-cols-2 gap-3 sm:gap-4">
            <article class="min-w-0 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Store credit amount</p>
                        <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950 sm:text-2xl">{{ $naira($offer->amount) }}</p>
                    </div>
                    <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 sm:flex">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h2l2.2 11h9.5l2-7H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg>
                    </span>
                </div>
            </article>

            @if((float) $offer->commission_amount > 0)
                <article class="min-w-0 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Commission ({{ rtrim(rtrim((string) $offer->commission_percent, '0'), '.') }}%)</p>
                            <p class="mt-2 break-words text-lg font-bold tabular-nums tracking-tight text-amber-950 sm:text-2xl">{{ $naira($offer->commission_amount) }}</p>
                        </div>
                        <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 sm:flex">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/></svg>
                        </span>
                    </div>
                </article>
            @endif

            <article class="col-span-2 min-w-0 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4 {{ (float) $offer->commission_amount > 0 ? 'sm:col-span-1' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Total you must pay</p>
                        <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-indigo-950 sm:text-2xl">{{ $naira($offer->repayable_amount) }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                </div>
            </article>

            <article class="col-span-2 min-w-0 rounded-xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-3 shadow-sm sm:p-4 {{ (float) $offer->commission_amount > 0 ? 'sm:col-span-1' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Pay by</p>
                        <p class="mt-2 break-words text-xl font-bold tracking-tight text-blue-950 sm:text-2xl">{{ $offer->due_date->format('j F Y') }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                    </span>
                </div>
            </article>
        </section>

        {{-- Details form --}}
        <form method="POST" action="{{ route('store-credit.public.submit', ['token' => $token]) }}" data-submit-spinner data-loading-text="Submitting..."
              class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @csrf

            {{-- Your details --}}
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Your details</h2>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:gap-5 sm:p-6">
                <div class="min-w-0">
                    <label for="person_name" class="block text-sm font-semibold text-slate-700">Full name</label>
                    <input id="person_name" name="person_name" type="text" autocomplete="name"
                           value="{{ old('person_name', $offer->person_name) }}"
                           aria-invalid="{{ $errors->has('person_name') ? 'true' : 'false' }}"
                           class="mt-1.5 {{ $inputBase }} {{ $errors->has('person_name') ? $inputErr : $inputOk }}">
                    @error('person_name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="min-w-0">
                    <label for="person_phone" class="block text-sm font-semibold text-slate-700">Phone number</label>
                    <input id="person_phone" name="person_phone" type="tel" autocomplete="tel"
                           value="{{ old('person_phone', $offer->person_phone) }}"
                           aria-invalid="{{ $errors->has('person_phone') ? 'true' : 'false' }}"
                           class="mt-1.5 {{ $inputBase }} {{ $errors->has('person_phone') ? $inputErr : $inputOk }}">
                    @error('person_phone')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label for="person_address" class="block text-sm font-semibold text-slate-700">Current address</label>
                    <textarea id="person_address" name="person_address" rows="3" autocomplete="street-address"
                              aria-invalid="{{ $errors->has('person_address') ? 'true' : 'false' }}"
                              class="mt-1.5 {{ $inputBase }} {{ $errors->has('person_address') ? $inputErr : $inputOk }}">{{ old('person_address') }}</textarea>
                    @error('person_address')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Consent and submit --}}
            <div class="space-y-4 border-t border-slate-100 bg-slate-50/60 p-4 sm:p-6">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 sm:p-4">
                    <label class="flex cursor-pointer items-start gap-3 text-sm leading-6 text-slate-800">
                        <input type="checkbox" name="consent" value="1"
                               aria-invalid="{{ $errors->has('consent') ? 'true' : 'false' }}"
                               class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 text-amber-600 focus:ring-amber-500" @checked(old('consent'))>
                        <span>
                            I have read and accept the
                            <a href="{{ route('store-credit.terms') }}" target="_blank" rel="noopener" class="font-semibold text-amber-800 underline">store credit terms and conditions</a>
                            (version {{ $termsVersion }}). I agree to pay the total above by the due date, together with any late charge and recovery costs described in those terms.
                        </span>
                    </label>
                    @error('consent')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <button type="submit"
                        class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2 sm:w-auto">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    Accept and submit
                </button>
            </div>
        </form>
    </div>
</div>
@endsection