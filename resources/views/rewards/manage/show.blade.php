@extends('layouts.app')

@section('content')
@php
    $mask = fn ($p) => substr((string) $p, 0, 4).'****'.substr((string) $p, -3);
    $tz = config('stores.timezone', 'Africa/Lagos');
    $fmt = fn ($d) => $d ? $d->timezone($tz)->format('j M Y, g:i a') : '—';
@endphp
<div class="mx-auto max-w-4xl space-y-5 px-3 py-4 sm:px-6 sm:py-8">
    <a href="{{ route('rewards.manage.index') }}" class="text-sm font-semibold text-indigo-700 hover:underline">&larr; All rewards</a>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-950">Reward for {{ $reward->sale?->sale_number }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $reward->store?->name }}</p>
            </div>
            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700" data-reward-status>{{ ucfirst($reward->status) }}</span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Reward</dt><dd class="font-semibold">₦{{ number_format((float) $reward->reward_amount, 0) }}</dd></div>
            <div><dt class="text-slate-500">Sale amount</dt><dd class="font-semibold">₦{{ number_format((float) $reward->sale_amount, 2) }}</dd></div>
            <div><dt class="text-slate-500">Phone</dt><dd class="font-mono">{{ $mask($reward->phone) }}</dd></div>
            <div><dt class="text-slate-500">Network</dt><dd>{{ $reward->network ? strtoupper($reward->network) : '—' }}</dd></div>
            <div><dt class="text-slate-500">Vendor reference</dt><dd class="break-all font-mono text-xs">{{ $reward->vendor_reference ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Claimed</dt><dd>{{ $fmt($reward->claimed_at) }}</dd></div>
            <div><dt class="text-slate-500">Delivered</dt><dd>{{ $fmt($reward->delivered_at) }}</dd></div>
            <div><dt class="text-slate-500">Created</dt><dd>{{ $fmt($reward->created_at) }}</dd></div>
        </dl>

        @if ($reward->failure_reason)
            <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">Failure: {{ $reward->failure_reason }}</p>
        @endif
        @if ($reward->needs_review_at)
            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">Needs review: {{ $reward->review_reason }}</p>
        @endif

        @if ($canRetry)
            <button type="button" data-open-dialog="reward-retry" class="oy-btn oy-btn-primary mt-5 min-h-10">Retry delivery</button>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-950">History</h2>
        <ol class="mt-3 space-y-2 text-sm" data-reward-timeline>
            @foreach ($reward->events as $event)
                <li class="rounded-lg border border-slate-100 px-3 py-2">
                    <span class="font-semibold">{{ str_replace('_', ' ', $event->event_type) }}</span>
                    <span class="text-slate-500"> &middot; {{ $fmt($event->created_at) }}@if ($event->actor) &middot; {{ $event->actor->name }}@endif</span>
                    @if (! empty($event->details['reason']))<p class="mt-1 text-slate-600">{{ $event->details['reason'] }}</p>@endif
                </li>
            @endforeach
        </ol>
    </section>

    @if ($canRetry)
        <dialog id="reward-retry" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('rewards.manage.retry', $reward) }}" class="space-y-3 p-5" data-submit-spinner>
                @csrf
                <h2 class="text-lg font-bold text-slate-950">Retry delivery</h2>
                <p class="text-sm text-slate-600">The vendor is asked about the earlier purchase first, so nothing is bought twice.</p>
                <label for="retry-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                <textarea id="retry-reason" name="reason" rows="3" required minlength="10" maxlength="300"
                          class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('reason') }}</textarea>
                @error('reason') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('reward') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Retrying..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Retry</button>
                </div>
            </form>
        </dialog>
        @if (session('reopen') === 'reward-retry' || $errors->has('reason') || $errors->has('reward'))
            <script>document.getElementById('reward-retry')?.showModal?.();</script>
        @endif
    @endif

    @if ($canReview)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm" data-review-panel>
            <p class="text-sm text-amber-900">This reward is flagged for review. Clearing the flag records who checked it and why. It does not change the delivery.</p>
            <button type="button" data-open-dialog="reward-review" class="oy-btn oy-btn-secondary mt-3 min-h-10">Mark reviewed</button>
        </section>
        <dialog id="reward-review" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('rewards.manage.reviewed', $reward) }}" class="space-y-3 p-5" data-submit-spinner>
                @csrf
                <h2 class="text-lg font-bold text-slate-950">Mark reviewed</h2>
                <label for="review-note" class="block text-sm font-semibold text-slate-800">What did you check?</label>
                <textarea id="review-note" name="review_note" rows="3" required minlength="10" maxlength="300"
                          class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('review_note') }}</textarea>
                @error('review_note') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Saving..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Clear flag</button>
                </div>
            </form>
        </dialog>
        @if (session('reopen') === 'reward-review' || $errors->has('review_note'))
            <script>document.getElementById('reward-review')?.showModal?.();</script>
        @endif
    @endif
</div>
@endsection
