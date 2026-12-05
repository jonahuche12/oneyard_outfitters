@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
@endphp
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" id="principal-withdrawal">
    <h2 class="text-lg font-semibold text-slate-900">Withdraw principal</h2>
    <p class="mt-1 text-sm text-slate-600">
        Give {{ $principalNoticeDays }} days' notice to withdraw principal. It keeps earning until it is released.
        Once released it goes to your wallet, and you withdraw it from there.
    </p>

    @if ($errors->has('withdrawal') || $errors->has('amount'))
        <p class="mt-2 text-xs text-rose-600">{{ $errors->first('withdrawal') ?: $errors->first('amount') }}</p>
    @endif

    @if ($principalOpen)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">{{ $money($principalOpen->amount) }} requested on {{ $principalOpen->requested_on->format('d M Y') }}</p>
            <p class="mt-1">
                @if ($principalOpen->isMature())
                    The notice period is over. Finance will release it to your wallet.
                @else
                    {{ $principalOpen->daysRemaining() }} days remaining. Earliest release: {{ $principalOpen->matures_on->format('d M Y') }}.
                @endif
            </p>
            <form method="POST" action="{{ route('arbitrage.partner.principal.cancel', $principalOpen) }}" class="mt-3"
                  data-submit-spinner data-loading-text="Cancelling...">
                @csrf
                <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-700">Cancel notice</button>
            </form>
        </div>
    @elseif (! $termsOk)
        <p class="mt-3 text-sm text-slate-600">Accept the current partnership terms to give notice.</p>
    @elseif (bccomp($principalWithdrawable, (string) $principalMinimum, 2) < 0)
        <p class="mt-3 text-sm text-slate-600">
            You have no principal available to withdraw yet. Only principal that already counts can be withdrawn. The minimum is {{ $money($principalMinimum) }}.
        </p>
    @else
        <form method="POST" action="{{ route('arbitrage.partner.principal.request') }}" class="mt-4 flex flex-wrap items-end gap-3"
              data-submit-spinner data-loading-text="Submitting...">
            @csrf
            <div class="grow">
                <label for="pw-amount" class="block text-sm font-medium text-slate-700">Amount (₦)</label>
                <input id="pw-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">You can withdraw up to {{ $money($principalWithdrawable) }} (minimum {{ $money($principalMinimum) }}).</p>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Give notice</button>
        </form>
    @endif
</div>
