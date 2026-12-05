@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
    $canSubmit = $position['can_reinvest'] && bccomp($position['reinvestable'], $position['reinvest_minimum'], 2) >= 0;
@endphp

<section id="arbitrage-principal" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-sky-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
        </span>
        <div class="min-w-0">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Arbitrage principal</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">The capital you have invested. It is separate from the wallet balance above and cannot be withdrawn from here.</p>
        </div>
    </div>

    <div class="grid gap-3 p-4 sm:grid-cols-3 sm:gap-4 sm:p-6">
        <div class="rounded-xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-xs font-bold text-sky-700">Total principal</p>
            <div class="mt-2 text-2xl font-bold tabular-nums tracking-tight text-sky-950 sm:text-3xl" data-principal-total>{{ $money($position['total']) }}</div>
        </div>

        <div class="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-xs font-bold text-emerald-700">Earning in the current cycle</p>
            <div class="mt-2 text-2xl font-bold tabular-nums tracking-tight text-emerald-950 sm:text-3xl" data-principal-counted>{{ $money($position['counted']) }}</div>
        </div>

        <div class="rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <p class="text-xs font-bold text-amber-700">Starts earning in the next cycle</p>
            <div class="mt-2 text-2xl font-bold tabular-nums tracking-tight text-amber-950 sm:text-3xl" data-principal-later>{{ $money($position['later']) }}</div>
        </div>
    </div>

    <div class="space-y-4 border-t border-slate-100 p-4 sm:p-6">
        @if (bccomp($position['pending_deposits'], '0', 2) > 0)
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900 sm:text-sm">
                Waiting for confirmation: {{ $money($position['pending_deposits']) }}. A deposit becomes principal only after it is confirmed.
            </p>
        @endif

        <p class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-5 text-slate-600 sm:text-sm">
            Reinvesting moves money from <span class="font-semibold">Available to withdraw</span> into your principal. It starts earning from the next cycle that begins after today and cannot be undone.
            Earned from arbitrage so far: {{ $money($position['earned']) }}. Reinvested so far: {{ $money($position['reinvested']) }}.
        </p>

        @if ($position['profile_status'] === null)
            <p class="text-xs text-slate-600 sm:text-sm">Your account has partner access but no partner profile yet. Please ask an administrator to enrol you.</p>
        @elseif ($position['profile_status'] !== 'active')
            <p class="text-xs text-slate-600 sm:text-sm">Your partner profile is not active, so reinvesting is not available.</p>
        @elseif (! $position['terms_ok'])
            <p class="text-xs text-slate-600 sm:text-sm">
                To reinvest, first <a class="font-semibold text-indigo-700 underline" href="{{ route('arbitrage.partner.show') }}">accept the partnership terms</a>.
            </p>
        @elseif (! $canSubmit)
            <p class="text-xs text-slate-600 sm:text-sm">You have no earnings available to reinvest yet. The minimum is {{ $money($position['reinvest_minimum']) }}.</p>
        @else
            <form method="POST" action="{{ route('arbitrage.partner.reinvest') }}" class="flex flex-wrap items-end gap-3" data-submit-spinner>
                @csrf
                <input type="hidden" name="return_to" value="wallet">
                <label class="block text-sm font-semibold text-indigo-800">Amount to reinvest (₦)
                    <input type="text" name="amount" inputmode="decimal" required value="{{ old('amount') }}"
                           class="mt-1 block w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal text-slate-900">
                </label>
                <button type="submit" data-loading-text="Reinvesting..."
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                    Reinvest
                </button>
            </form>
            <p class="text-xs text-slate-500">You can reinvest up to {{ $money($position['reinvestable']) }} (minimum {{ $money($position['reinvest_minimum']) }}).</p>
        @endif

        <p class="text-xs">
            <a class="font-semibold text-indigo-700 underline" href="{{ route('arbitrage.partner.show') }}">Deposits, weekly credits and arbitrage details</a>
        </p>
    </div>
</section>
