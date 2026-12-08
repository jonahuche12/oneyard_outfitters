@extends('layouts.app')

@section('content')
@php
    $field = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1 sm:text-sm ';
    $ok = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $bad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $cls = fn ($n) => $field.($errors->has($n) ? $bad : $ok);
    $err = fn ($n) => $errors->has($n) ? new \Illuminate\Support\HtmlString('<p class="mt-1.5 text-xs text-red-600">'.e($errors->first($n)).'</p>') : '';
@endphp
<div class="mx-auto max-w-3xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('arbitrage.partner.show') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to partnership
            </a>
            <div class="mt-3 flex items-start gap-3 sm:mt-4 sm:gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-cyan-300">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="min-w-0">
                    <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Identity verification (KYC)</h1>
                    <p class="mt-1 text-xs text-slate-300 sm:text-sm">Your details are encrypted, used only to verify your identity, and shown only to authorised reviewers.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Feedback --}}
    @if ($rejection)
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
            <p>Your last submission was not approved: {{ $rejection }}</p>
        </div>
    @endif
    @if ($errors->has('kyc') || $errors->has('terms') || $errors->has('partner'))
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
            <p>{{ $errors->first('kyc') ?: ($errors->first('terms') ?: $errors->first('partner')) }}</p>
        </div>
    @endif

    @if (! empty($draftRestored))
        <div class="flex flex-col gap-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900 sm:flex-row sm:items-center sm:justify-between" role="status">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <p>We restored your saved progress. For your safety your BVN, NIN and documents are never saved, so please enter them again.</p>
            </div>
            <form method="POST" action="{{ route('arbitrage.partner.kyc.draft.clear') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="shrink-0 rounded-lg px-1 text-sm font-semibold text-indigo-700 underline focus:outline-none focus:ring-2 focus:ring-indigo-500">Start over</button>
            </form>
        </div>
    @endif

    {{-- Wizard form --}}
    <form method="POST" action="{{ route('arbitrage.partner.kyc.store') }}" enctype="multipart/form-data" autocomplete="off" data-submit-spinner data-kyc-wizard data-kyc-draft-url="{{ route('arbitrage.partner.kyc.draft') }}" data-kyc-restored="{{ ! empty($draftRestored) ? '1' : '0' }}" data-kyc-max-kb="{{ (int) config('arbitrage.kyc.max_document_kb', 5120) }}" data-kyc-errors="{{ $errors->any() ? '1' : '0' }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        @csrf

        @if ($errors->any())
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-900 sm:text-sm">For your safety, your BVN, NIN and documents are never kept after an error. Please enter them again.</p>
        @endif

        <div data-kyc-progress class="hidden space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
            <div class="flex items-center justify-between gap-3 text-sm">
                <p class="font-bold text-slate-900" data-kyc-step-label aria-live="polite"></p>
                <p class="shrink-0 text-xs font-semibold tabular-nums text-slate-500" data-kyc-percent></p>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Form progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-kyc-track>
                <div class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width: 0%" data-kyc-bar></div>
            </div>
            <ol class="flex flex-wrap gap-1.5" data-kyc-dots></ol>
            <p class="text-xs text-slate-500" data-kyc-save-status aria-live="polite"></p>
        </div>

        {{-- Step 1 --}}
        <fieldset class="space-y-4" data-kyc-step="1" data-kyc-title="About you">
            <legend class="flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                About you
            </legend>
            <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="legal_name">Full legal name</label>
                <input id="legal_name" name="legal_name" value="{{ old('legal_name') }}" class="{{ $cls('legal_name') }}" required>{{ $err('legal_name') }}</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="date_of_birth">Date of birth</label>
                    <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="{{ $cls('date_of_birth') }}" required>{{ $err('date_of_birth') }}</div>
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="phone">Phone number</label>
                    <input id="phone" name="phone" inputmode="tel" value="{{ old('phone') }}" class="{{ $cls('phone') }}" required>{{ $err('phone') }}</div>
            </div>
            <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="address">Residential address</label>
                <textarea id="address" name="address" rows="2" class="{{ $cls('address') }}" required>{{ old('address') }}</textarea>{{ $err('address') }}</div>
        </fieldset>

        {{-- Step 2 --}}
        <fieldset class="space-y-4" data-kyc-step="2" data-kyc-title="Identity">
            <legend class="flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.7-2 3-2s2.5.5 3 2M14 10h4M14 14h3"/></svg></span>
                Identity numbers
            </legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="bvn">BVN (11 digits)</label>
                    <input id="bvn" name="bvn" inputmode="numeric" maxlength="11" autocomplete="off" class="{{ $cls('bvn') }} tabular-nums" required>{{ $err('bvn') }}</div>
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="nin">NIN (11 digits)</label>
                    <input id="nin" name="nin" inputmode="numeric" maxlength="11" autocomplete="off" class="{{ $cls('nin') }} tabular-nums" required>{{ $err('nin') }}</div>
            </div>
            <p class="flex items-start gap-2 text-xs text-slate-500">
                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                For your safety these are never filled in again if the form shows an error.
            </p>
        </fieldset>

        {{-- Step 3 --}}
        <fieldset class="space-y-4" data-kyc-step="3" data-kyc-title="Documents">
            <legend class="flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></span>
                Documents
            </legend>
            @include('arbitrage.kyc.partials.upload', ['field' => 'id_document', 'label' => 'Government ID (JPG, PNG, WebP or PDF, max 5 MB)', 'kind' => 'id', 'accept' => '.jpg,.jpeg,.png,.webp,.pdf'])
            @include('arbitrage.kyc.partials.upload', ['field' => 'selfie', 'label' => 'Selfie holding your ID (JPG, PNG or WebP, max 5 MB)', 'kind' => 'selfie', 'accept' => '.jpg,.jpeg,.png,.webp'])
        </fieldset>

        {{-- Step 4 --}}
        <fieldset class="space-y-4" data-kyc-step="4" data-kyc-title="Funds and next of kin">
            <legend class="flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg></span>
                Source of funds and next of kin
            </legend>
            <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="source_of_funds">Where does the money you will deposit come from?</label>
                <textarea id="source_of_funds" name="source_of_funds" rows="2" class="{{ $cls('source_of_funds') }}" required>{{ old('source_of_funds') }}</textarea>{{ $err('source_of_funds') }}</div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="next_of_kin_name">Next of kin</label>
                    <input id="next_of_kin_name" name="next_of_kin_name" value="{{ old('next_of_kin_name') }}" class="{{ $cls('next_of_kin_name') }}" required>{{ $err('next_of_kin_name') }}</div>
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="next_of_kin_phone">Their phone</label>
                    <input id="next_of_kin_phone" name="next_of_kin_phone" inputmode="tel" value="{{ old('next_of_kin_phone') }}" class="{{ $cls('next_of_kin_phone') }}" required>{{ $err('next_of_kin_phone') }}</div>
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-800" for="next_of_kin_relationship">Relationship</label>
                    <select id="next_of_kin_relationship" name="next_of_kin_relationship" class="{{ $cls('next_of_kin_relationship') }}" required>
                        <option value="">Select...</option>
                        @foreach (config('arbitrage.kyc.relationships', []) as $relationship)
                            <option value="{{ $relationship }}" @selected(old('next_of_kin_relationship') === $relationship)>{{ $relationship }}</option>
                        @endforeach
                    </select>{{ $err('next_of_kin_relationship') }}</div>
            </div>
        </fieldset>

        {{-- Step 5 --}}
        <div data-kyc-step="5" data-kyc-title="Consent" class="space-y-4">
            <h2 class="flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>
                Confirm and submit
            </h2>
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-900 sm:text-sm">
                DRAFT consent wording ({{ $consentVersion }}). To be replaced with the approved text before launch.
            </div>
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-sm text-slate-700 sm:p-4">
                <input type="checkbox" name="consent" value="1" class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" required>
                <span>I confirm these details are mine and true, and I consent to Oneyard Outfitters collecting and storing them to verify my identity.</span>
            </label>
            {{ $err('consent') }}
        </div>

        {{-- Wizard navigation --}}
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <button type="button" data-kyc-back class="hidden min-h-11 items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>Back
            </button>
            <div class="flex sm:ml-auto">
                <button type="button" data-kyc-next class="hidden min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-700 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-1 sm:w-auto">Next<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 6 6 6-6 6"/></svg></button>
                <button type="submit" data-kyc-submit data-loading-text="Submitting..." class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-1 sm:w-auto">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>Submit for review
                </button>
            </div>
        </div>
    </form>
</div>
@endsection