@php
    $arErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $arPartner = \App\Models\ArbitragePartner::query()->where('user_id', auth()->id())->first();
    $arEnabled = (bool) config('arbitrage.auto_reinvest_enabled');
    $arCurrent = (int) ($arPartner?->auto_reinvest_percent ?? 0);
    $arHistory = $arPartner
        ? \App\Models\ArbitrageReinvestSetting::query()->where('user_id', auth()->id())->latest('id')->limit(5)->get()
        : collect();
    $arTermsOk = $arPartner
        && $arPartner->terms_accepted_at !== null
        && $arPartner->terms_version === (string) config('arbitrage.terms_version');
    $arCanTurnOn = $arEnabled && $arPartner && $arPartner->status === 'active' && $arTermsOk;
    $arOptions = $arCanTurnOn ? \App\Models\ArbitragePartner::AUTO_REINVEST_PERCENTS : [];
    $arMessage = $arErrors->first('percent') ?: ($arErrors->first('confirm') ?: ($arErrors->first('terms') ?: $arErrors->first('partner')));
@endphp

@if ($arPartner)
<section id="auto-reinvest" aria-labelledby="auto-reinvest-title" class="overflow-hidden rounded-2xl border border-indigo-200 bg-white shadow-sm">
    <div class="border-b border-indigo-100 bg-indigo-50/60 px-4 py-4 sm:px-6">
        <h2 id="auto-reinvest-title" class="text-base font-bold text-slate-900 sm:text-lg">Automatic reinvestment</h2>
        <p class="mt-0.5 text-xs text-slate-600 sm:text-sm">Choose how much of each payout is moved into your principal for you. The rest stays in your wallet.</p>
    </div>

    <div class="space-y-4 p-4 sm:p-6">
        @if (! $arEnabled && $arCurrent === 0)
            <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-600">
                Automatic reinvestment is not available yet. You can still reinvest your earnings yourself from your wallet.
            </p>
        @else
            <p class="text-sm text-slate-700">
                @if ($arCurrent > 0)
                    <span class="font-semibold text-indigo-800">Currently reinvesting {{ $arCurrent }}% of each payout.</span>
                @else
                    <span class="font-semibold text-slate-800">Automatic reinvestment is off.</span>
                @endif
            </p>

            @if ($arEnabled && ! $arCanTurnOn)
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    @if (! $arTermsOk) Accept the current partnership terms to turn this on.
                    @else Your partner profile is not active, so this cannot be turned on.
                    @endif
                </p>
            @endif

            @if ($arMessage)
                <p class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $arMessage }}</p>
            @endif

            <form method="POST" action="{{ route('arbitrage.partner.auto-reinvest') }}" data-submit-spinner data-loading-text="Saving…" class="space-y-4">
                @csrf
                @if (! empty($returnTo ?? null))<input type="hidden" name="return_to" value="{{ $returnTo }}">@endif

                <fieldset class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                    <legend class="sr-only">Share of each payout to reinvest</legend>
                    @foreach (array_merge([0], $arOptions) as $p)
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm font-semibold text-slate-800 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-900">
                            <input type="radio" name="percent" value="{{ $p }}" @checked((int) old('percent', $arCurrent) === $p) class="h-4 w-4 text-indigo-600">
                            {{ $p === 0 ? 'Off' : $p.'%' }}
                        </label>
                    @endforeach
                </fieldset>

                @if ($arCanTurnOn)
                    <label class="flex items-start gap-2 text-xs text-slate-600 sm:text-sm">
                        <input type="checkbox" name="confirm" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300">
                        <span>I understand that reinvested earnings become part of my principal, count from the next cycle, and can only be withdrawn with the notice period that applies to principal. A change applies from the next payout.</span>
                    </label>
                @endif

                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Save</button>
            </form>

            @if ($arHistory->isNotEmpty())
                <details class="text-xs text-slate-600">
                    <summary class="cursor-pointer font-semibold text-indigo-700">Recent changes</summary>
                    <ul class="mt-2 space-y-1">
                        @foreach ($arHistory as $h)
                            <li>{{ $h->created_at->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i A') }}: {{ $h->old_percent }}% to {{ $h->new_percent }}%</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        @endif
    </div>
</section>
@endif
