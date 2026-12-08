@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);

    $icons = [
        'withdraw' => '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert' => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );
@endphp
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" id="principal-withdrawal">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-rose-50 px-4 py-4 sm:px-6">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">{{ $ico('withdraw') }}</span>
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Withdraw principal</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Give notice to release principal to your wallet.</p>
        </div>
    </div>

    <div class="p-4 sm:p-6">
        <p class="text-sm text-slate-600">
            Give {{ $principalNoticeDays }} days' notice to withdraw principal. It keeps earning until it is released.
            Once released it goes to your wallet, and you withdraw it from there.
        </p>

        @if ($errors->has('withdrawal') || $errors->has('amount'))
            <p class="mt-3 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700" role="alert">
                {{ $ico('alert', 'mt-0.5 h-4 w-4 shrink-0') }}
                <span class="min-w-0 break-words">{{ $errors->first('withdrawal') ?: $errors->first('amount') }}</span>
            </p>
        @endif

        @if ($principalOpen)
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 sm:p-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">{{ $ico('clock', 'h-4 w-4') }}</span>
                    <div class="min-w-0">
                        <p class="font-bold tabular-nums">{{ $money($principalOpen->amount) }} requested on {{ $principalOpen->requested_on->format('d M Y') }}</p>
                        <p class="mt-1 text-xs sm:text-sm">
                            @if ($principalOpen->isMature())
                                The notice period is over. Finance will release it to your wallet.
                            @else
                                {{ $principalOpen->daysRemaining() }} days remaining. Earliest release: {{ $principalOpen->matures_on->format('d M Y') }}.
                            @endif
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('arbitrage.partner.principal.cancel', $principalOpen) }}" class="mt-3 border-t border-amber-200 pt-3"
                      data-submit-spinner data-loading-text="Cancelling...">
                    @csrf
                    <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-300 sm:w-auto">
                        {{ $ico('x', 'h-4 w-4') }}Cancel notice
                    </button>
                </form>
            </div>
        @elseif (! $termsOk)
            <p class="mt-4 flex items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                {{ $ico('lock', 'mt-0.5 h-4 w-4 shrink-0 text-slate-400') }}
                <span class="min-w-0">Accept the current partnership terms to give notice.</span>
            </p>
        @elseif (bccomp($principalWithdrawable, (string) $principalMinimum, 2) < 0)
            <p class="mt-4 flex items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                {{ $ico('info', 'mt-0.5 h-4 w-4 shrink-0 text-slate-400') }}
                <span class="min-w-0">You have no principal available to withdraw yet. Only principal that already counts can be withdrawn. The minimum is {{ $money($principalMinimum) }}.</span>
            </p>
        @else
            <form method="POST" action="{{ route('arbitrage.partner.principal.request') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-start sm:gap-4"
                  data-submit-spinner data-loading-text="Submitting...">
                @csrf
                <div class="min-w-0">
                    <label for="pw-amount" class="block text-sm font-semibold text-slate-800">Amount (₦)</label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                        <input id="pw-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                               aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}"
                               class="block w-full rounded-lg border bg-white py-2.5 pl-8 pr-3 text-base text-slate-900 shadow-sm focus:outline-none focus:ring-1 sm:text-sm {{ $errors->has('amount') ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500' }}">
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500">You can withdraw up to {{ $money($principalWithdrawable) }} (minimum {{ $money($principalMinimum) }}).</p>
                </div>
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:mt-[1.625rem] sm:w-auto">Give notice</button>
            </form>
        @endif
    </div>
</section>