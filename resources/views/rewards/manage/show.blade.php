@extends('layouts.app')

@section('content')
@php
    $mask = fn ($p) => substr((string) $p, 0, 4).'****'.substr((string) $p, -3);
    $tz = config('stores.timezone', 'Africa/Lagos');
    $fmt = fn ($d) => $d ? $d->timezone($tz)->format('j M Y, g:i a') : '—';
    $heroTone = [
        'pending' => 'bg-white/10 text-slate-200', 'sent' => 'bg-blue-400/15 text-blue-300',
        'claimed' => 'bg-indigo-400/20 text-indigo-200', 'delivering' => 'bg-amber-400/15 text-amber-300',
        'delivered' => 'bg-emerald-400/15 text-emerald-300', 'failed' => 'bg-rose-400/15 text-rose-300',
        'unknown' => 'bg-amber-400/15 text-amber-300', 'cancelled' => 'bg-white/10 text-slate-300',
        'expired' => 'bg-white/10 text-slate-300',
    ];
@endphp
<div class="mx-auto max-w-4xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">

    {{-- Reward identity and actions --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('rewards.manage.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                All rewards
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <span data-reward-status class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold sm:text-xs {{ $heroTone[$reward->status] ?? $heroTone['pending'] }}">{{ ucfirst($reward->status) }}</span>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Reward for {{ $reward->sale?->sale_number }}</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">{{ $reward->store?->name }}</p>
                </div>

                @if ($canRetry || $canResend)
                    <div class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:flex sm:gap-3">
                        @if ($canRetry)
                            <button type="button" data-open-dialog="reward-retry" class="flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl bg-emerald-500 px-2 py-2 text-center text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/></svg>
                                <span class="text-[10px] font-bold leading-tight sm:text-xs">Retry delivery</span>
                            </button>
                        @endif
                        @if ($canResend)
                            <button type="button" data-open-dialog="reward-resend" class="flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-2 py-2 text-center transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                                <svg class="h-5 w-5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg>
                                <span class="text-[10px] font-bold leading-tight text-white sm:text-xs">Resend claim link</span>
                            </button>
                        @endif
                    </div>
                @endif
            </div>

            @if (! $canResend && $resendHint)
                <p class="mt-4 flex items-start gap-2 rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-xs text-slate-300" data-resend-hint>
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
                    <span class="min-w-0">{{ $resendHint }}</span>
                </p>
            @endif
        </div>

        {{-- Failure and review notices --}}
        @if ($reward->failure_reason || $reward->needs_review_at)
            <div class="space-y-2.5 border-t border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                @if ($reward->failure_reason)
                    <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/></svg></span>
                        <p class="min-w-0 break-words text-sm text-rose-900">Failure: {{ $reward->failure_reason }}</p>
                    </div>
                @endif
                @if ($reward->needs_review_at)
                    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg></span>
                        <p class="min-w-0 break-words text-sm text-amber-900">Needs review: {{ $reward->review_reason }}</p>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- Review panel --}}
    @if ($canReview)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm sm:p-5" data-review-panel>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg></span>
                    <p class="min-w-0 text-sm text-amber-900">This reward is flagged for review. Clearing the flag records who checked it and why. It does not change the delivery.</p>
                </div>
                <button type="button" data-open-dialog="reward-review" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">Mark reviewed</button>
            </div>
        </section>
    @endif

    {{-- Reward details --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7"/><path d="M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7Zm0 0h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7Z"/></svg></span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Reward details</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Amounts, contact and delivery record.</p>
                </div>
            </div>
        </div>

        <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5">
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Reward</dt><dd class="mt-1 break-words text-base font-bold tabular-nums text-slate-900">₦{{ number_format((float) $reward->reward_amount, 0) }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h2l2.2 11h9.5l2-7H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Sale amount</dt><dd class="mt-1 break-words text-base font-bold tabular-nums text-slate-900">₦{{ number_format((float) $reward->sale_amount, 2) }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18h3"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Phone</dt><dd class="mt-1 break-words font-mono text-sm font-semibold text-slate-900">{{ $mask($reward->phone) }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Network</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $reward->network ? strtoupper($reward->network) : '—' }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:col-span-2 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Vendor reference</dt><dd class="mt-1 break-all font-mono text-xs font-semibold text-slate-900">{{ $reward->vendor_reference ?: '—' }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Claimed</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $fmt($reward->claimed_at) }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Delivered</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $fmt($reward->delivered_at) }}</dd></div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:col-span-2 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Created</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $fmt($reward->created_at) }}</dd></div>
            </div>
        </dl>
    </section>

    {{-- History --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 ring-1 ring-slate-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">History</h2>
            </div>
        </div>
        <ol class="space-y-2 p-3 text-sm sm:p-5" data-reward-timeline>
            @foreach ($reward->events as $event)
                <li class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/50 px-3 py-2.5">
                    <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-indigo-500 ring-4 ring-indigo-100"></span>
                    <div class="min-w-0">
                        <span class="font-semibold capitalize text-slate-900">{{ str_replace('_', ' ', $event->event_type) }}</span>
                        <span class="text-slate-500"> &middot; {{ $fmt($event->created_at) }}@if ($event->actor) &middot; {{ $event->actor->name }}@endif</span>
                        @if (! empty($event->details['reason']))<p class="mt-1 break-words text-slate-600">{{ $event->details['reason'] }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Retry dialog --}}
    @if ($canRetry)
        <dialog id="reward-retry" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('rewards.manage.retry', $reward) }}" class="space-y-3 p-4 sm:p-6" data-submit-spinner>
                @csrf
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-950 sm:text-lg">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/></svg></span>
                    Retry delivery
                </h2>
                <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">The vendor is asked about the earlier purchase first, so nothing is bought twice.</p>
                <div>
                    <label for="retry-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                    <textarea id="retry-reason" name="reason" rows="3" required minlength="10" maxlength="300"
                              class="mt-1.5 block w-full rounded-lg border {{ $errors->has('reason') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">{{ old('reason') }}</textarea>
                    @error('reason') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('reward') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Retrying..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Retry</button>
                </div>
            </form>
        </dialog>
        @if (session('reopen') === 'reward-retry' || $errors->has('reason') || $errors->has('reward'))
            <script>document.getElementById('reward-retry')?.showModal?.();</script>
        @endif
    @endif

    {{-- Review dialog --}}
    @if ($canReview)
        <dialog id="reward-review" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('rewards.manage.reviewed', $reward) }}" class="space-y-3 p-4 sm:p-6" data-submit-spinner>
                @csrf
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-950 sm:text-lg">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg></span>
                    Mark reviewed
                </h2>
                <div>
                    <label for="review-note" class="block text-sm font-semibold text-slate-800">What did you check?</label>
                    <textarea id="review-note" name="review_note" rows="3" required minlength="10" maxlength="300"
                              class="mt-1.5 block w-full rounded-lg border {{ $errors->has('review_note') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500">{{ old('review_note') }}</textarea>
                    @error('review_note') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Saving..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Clear flag</button>
                </div>
            </form>
        </dialog>
        @if (session('reopen') === 'reward-review' || $errors->has('review_note'))
            <script>document.getElementById('reward-review')?.showModal?.();</script>
        @endif
    @endif

    {{-- Resend dialog --}}
    @if ($canResend)
        @php
            $chosen = old('channels', array_values(array_filter([$hasEmail ? 'email' : null, $whatsappOn ? 'whatsapp' : null])));
        @endphp
        <dialog id="reward-resend" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('rewards.manage.resend', $reward) }}" class="space-y-3 p-4 sm:p-6" data-submit-spinner>
                @csrf
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-950 sm:text-lg">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/></svg></span>
                    Resend claim link
                </h2>
                <p class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">A new link goes to the contact details already on record, and the old link stops working.@if ($reward->status === 'failed') The vendor is asked about the earlier purchase first, so nothing is bought twice.@endif</p>
                <fieldset class="space-y-2">
                    <legend class="text-sm font-semibold text-slate-800">Send by</legend>
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm font-medium text-slate-800 {{ $hasEmail ? '' : 'opacity-60' }}">
                        <input type="checkbox" name="channels[]" value="email" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" {{ in_array('email', $chosen, true) ? 'checked' : '' }} {{ $hasEmail ? '' : 'disabled' }}>
                        <span>Email @unless ($hasEmail)<span class="text-xs text-slate-500">(no email on file)</span>@endunless</span>
                    </label>
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm font-medium text-slate-800 {{ $whatsappOn ? '' : 'opacity-60' }}">
                        <input type="checkbox" name="channels[]" value="whatsapp" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" {{ in_array('whatsapp', $chosen, true) ? 'checked' : '' }} {{ $whatsappOn ? '' : 'disabled' }}>
                        <span>WhatsApp @unless ($whatsappOn)<span class="text-xs text-slate-500">(switched off)</span>@endunless</span>
                    </label>
                </fieldset>
                @error('resend_channels') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div>
                    <label for="resend-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                    <textarea id="resend-reason" name="resend_reason" rows="3" required minlength="10" maxlength="300"
                              class="mt-1.5 block w-full rounded-lg border {{ $errors->has('resend_reason') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">{{ old('resend_reason') }}</textarea>
                    @error('resend_reason') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('resend_reward') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Sending..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Send link</button>
                </div>
            </form>
        </dialog>
        @if (session('reopen') === 'reward-resend' || $errors->has('resend_reason') || $errors->has('resend_reward') || $errors->has('resend_channels'))
            <script>document.getElementById('reward-resend')?.showModal?.();</script>
        @endif
    @endif
</div>
@endsection