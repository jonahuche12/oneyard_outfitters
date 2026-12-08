@extends('layouts.app')

@section('content')
@php
    $btn = 'inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg px-4 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-1 sm:w-auto';
    $row = fn ($k, $v, $wide = false) => new \Illuminate\Support\HtmlString(
        '<div class="min-w-0 rounded-xl border border-slate-100 bg-slate-50/70 p-3 sm:p-4'.($wide ? ' sm:col-span-2' : '').'">'
        .'<dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">'.e($k).'</dt>'
        .'<dd class="mt-1 break-words text-sm font-semibold text-slate-900">'.(($v !== null && $v !== '') ? e($v) : '—').'</dd></div>'
    );
    $statusTone = match ($submission->status) {
        'approved' => 'bg-emerald-400/15 text-emerald-300',
        'rejected' => 'bg-rose-400/15 text-rose-300',
        default => 'bg-amber-400/15 text-amber-300',
    };
@endphp
<div class="mx-auto max-w-4xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('arbitrage.kyc.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to reviews
            </a>
            <div class="mt-3 sm:mt-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/></svg>
                        Revision {{ $submission->revision }}
                    </span>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold sm:text-xs {{ $statusTone }}">{{ ucfirst($submission->status) }}</span>
                </div>
                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $submission->legal_name }}</h1>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
            <p>{{ $errors->first() }}</p>
        </div>
    @endif

    {{-- Details --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Details</h2>
        </div>
        <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5">
            {{ $row('Partner account', $submission->user->name) }}
            {{ $row('Date of birth', $submission->date_of_birth->format('d M Y')) }}
            {{ $row('Phone', $submission->phone) }}
            {{ $row('Submitted', $submission->submitted_at->format('d M Y H:i')) }}
            {{ $row('Address', $submission->address, true) }}
            {{ $row('Source of funds', $submission->source_of_funds, true) }}
            {{ $row('Next of kin', $submission->next_of_kin_name.' ('.$submission->next_of_kin_relationship.', '.$submission->next_of_kin_phone.')', true) }}
            @if ($submission->review_reason) {{ $row('Reviewer note', $submission->review_reason, true) }} @endif
        </dl>
    </section>

    {{-- Sensitive items --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-slate-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></span>
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Sensitive items</h2>
        </div>
        <div class="p-4 sm:p-6">
            @if (! $canSensitive)
                <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600 sm:p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <p>You cannot open the identity numbers or documents for this record.</p>
                </div>
            @else
                <p class="flex items-start gap-2 text-xs text-slate-500">
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    Each time you open an item it is logged with your name.
                </p>
                <div class="mt-4 space-y-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-sm sm:p-4">
                        <p class="font-semibold tabular-nums text-slate-800">BVN ending {{ $submission->bvn_last_four }} · NIN ending {{ $submission->nin_last_four }}</p>
                        @if ($revealed === 'identity_numbers')
                            <p class="mt-3 break-all rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-sm font-semibold text-slate-900">BVN {{ $data['bvn'] }} · NIN {{ $data['nin'] }}</p>
                        @else
                            <form method="POST" action="{{ route('arbitrage.kyc.reveal', [$submission, 'identity_numbers']) }}" class="mt-3">@csrf
                                <button type="submit" class="{{ $btn }} bg-slate-800 hover:bg-slate-900 focus:ring-slate-500">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>Show full numbers</button></form>
                        @endif
                    </div>
                    <div class="grid gap-2 sm:flex sm:flex-wrap">
                        <a data-kyc-file="id_document" href="{{ route('arbitrage.kyc.file', [$submission, 'id_document']) }}" target="_blank" rel="noopener" class="{{ $btn }} bg-indigo-700 hover:bg-indigo-800 focus:ring-indigo-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.7-2 3-2s2.5.5 3 2M14 10h4M14 14h3"/></svg>Open ID document</a>
                        <a href="{{ route('arbitrage.kyc.file', [$submission, 'selfie']) }}" target="_blank" rel="noopener" class="{{ $btn }} bg-indigo-700 hover:bg-indigo-800 focus:ring-indigo-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Open selfie</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Decision --}}
    @if ($canReview)
        <section class="grid gap-4 sm:grid-cols-2">
            <form method="POST" action="{{ route('arbitrage.kyc.approve', $submission) }}" data-submit-spinner data-kyc-approve data-seen-numbers="{{ $seenNumbers ? '1' : '0' }}" data-seen-id="{{ $seenId ? '1' : '0' }}" class="overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">@csrf
                <div class="flex items-center gap-3 border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-white px-4 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg></span>
                    <h2 class="text-base font-bold text-slate-900">Approve</h2>
                </div>
                <div class="p-4">
                    @unless ($seenNumbers && $seenId)
                        <p data-kyc-hint class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Open the full numbers and the ID document first.</p>
                    @endunless
                    <label class="mt-3 block text-sm font-semibold text-slate-800 first:mt-0" for="note">Note (optional)</label>
                    <input id="note" name="note" maxlength="500" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 sm:text-sm">
                    <button type="submit" data-kyc-approve-button data-loading-text="Approving..." class="{{ $btn }} mt-4 bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-300 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! ($seenNumbers && $seenId))>Approve</button>
                </div>
            </form>

            <form method="POST" action="{{ route('arbitrage.kyc.reject', $submission) }}" data-submit-spinner class="overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-sm">@csrf
                <div class="flex items-center gap-3 border-b border-rose-100 bg-gradient-to-r from-rose-50 via-white to-white px-4 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg></span>
                    <h2 class="text-base font-bold text-slate-900">Reject</h2>
                </div>
                <div class="p-4">
                    <label class="block text-sm font-semibold text-slate-800" for="reason">Reason the partner will see (10 to 500 characters)</label>
                    <textarea id="reason" name="reason" rows="2" minlength="10" maxlength="500" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500 sm:text-sm"></textarea>
                    <button type="submit" data-loading-text="Rejecting..." class="{{ $btn }} mt-4 bg-rose-600 hover:bg-rose-700 focus:ring-rose-300">Reject</button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection