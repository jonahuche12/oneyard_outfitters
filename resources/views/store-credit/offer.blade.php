@extends('layouts.public')

@section('content')
@php
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500';
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
@endphp

<section class="relative overflow-hidden bg-slate-950 text-white">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(245,158,11,0.16),_transparent_38%)]"></div>
    <div class="relative mx-auto max-w-3xl px-6 py-14 sm:px-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-amber-400">{{ $store->name }}</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Your credit offer</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-300">
            Hello {{ $offer->person_name }}. Please check the offer below, confirm your details, and accept the terms.
            This link is personal to you and expires on {{ $offer->token_expires_at->format('j F Y') }}.
        </p>
    </div>
</section>

<section class="bg-slate-50">
    <div class="mx-auto max-w-3xl space-y-6 px-6 py-10 sm:px-8">

        @if($errors->has('offer'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first('offer') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex justify-between px-5 py-3"><dt class="text-slate-500">Amount offered</dt><dd class="font-semibold text-slate-950">{{ $naira($offer->amount) }}</dd></div>
                @if((float) $offer->commission_amount > 0)
                    <div class="flex justify-between px-5 py-3"><dt class="text-slate-500">Commission ({{ rtrim(rtrim((string) $offer->commission_percent, '0'), '.') }}%)</dt><dd class="font-semibold text-slate-950">{{ $naira($offer->commission_amount) }}</dd></div>
                @endif
                <div class="flex justify-between px-5 py-3"><dt class="text-slate-500">Total you must repay</dt><dd class="font-semibold text-slate-950">{{ $naira($offer->repayable_amount) }}</dd></div>
                <div class="flex justify-between px-5 py-3"><dt class="text-slate-500">Repay by</dt><dd class="font-semibold text-slate-950">{{ $offer->due_date->format('j F Y') }}</dd></div>
            </dl>
        </div>

        <form method="POST" action="{{ route('store-credit.public.submit', ['token' => $token]) }}" data-submit-spinner data-loading-text="Submitting..."
              class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf

            <h2 class="text-lg font-semibold text-slate-950">Your details</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="person_name" class="block text-sm font-semibold text-slate-700">Full name</label>
                    <input id="person_name" name="person_name" type="text" autocomplete="name" class="{{ $input }}" value="{{ old('person_name', $offer->person_name) }}">
                    @error('person_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="person_phone" class="block text-sm font-semibold text-slate-700">Phone number</label>
                    <input id="person_phone" name="person_phone" type="tel" autocomplete="tel" class="{{ $input }}" value="{{ old('person_phone', $offer->person_phone) }}">
                    @error('person_phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="person_address" class="block text-sm font-semibold text-slate-700">Current address</label>
                <textarea id="person_address" name="person_address" rows="3" autocomplete="street-address" class="{{ $input }}">{{ old('person_address') }}</textarea>
                @error('person_address')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <h2 class="pt-2 text-lg font-semibold text-slate-950">Where should we send the money?</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="bank_code" class="block text-sm font-semibold text-slate-700">Bank</label>
                    <select id="bank_code" name="bank_code" class="{{ $input }}">
                        <option value="">Select your bank</option>
                        @foreach($banks as $code => $name)
                            <option value="{{ $code }}" @selected(old('bank_code') === (string) $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('bank_code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="account_name" class="block text-sm font-semibold text-slate-700">Account name</label>
                    <input id="account_name" name="account_name" type="text" autocomplete="off" class="{{ $input }}" value="{{ old('account_name') }}">
                    @error('account_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="account_number" class="block text-sm font-semibold text-slate-700">Account number (10 digits)</label>
                    <input id="account_number" name="account_number" type="text" inputmode="numeric" maxlength="10" autocomplete="off" class="{{ $input }}">
                    @error('account_number')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <label class="flex items-start gap-3 text-sm leading-6 text-slate-800">
                    <input type="checkbox" name="consent" value="1" class="mt-1 h-4 w-4 rounded border-slate-300" @checked(old('consent'))>
                    <span>
                        I have read and accept the
                        <a href="{{ route('store-credit.terms') }}" target="_blank" rel="noopener" class="font-semibold text-amber-800 underline">credit terms and conditions</a>
                        (version {{ $termsVersion }}). I agree to repay the total above by the due date, including any late charge and recovery costs described in those terms.
                    </span>
                </label>
                @error('consent')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="inline-flex w-full justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800 sm:w-auto">
                Accept and submit
            </button>
        </form>
    </div>
</section>
@endsection
