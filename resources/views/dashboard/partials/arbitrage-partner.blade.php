@can('area', App\Models\ArbitragePartner::class)
@php
    $pp = \App\Support\Arbitrage\ArbitragePartnerPosition::forUser(auth()->user());
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
@endphp
<section aria-label="Arbitrage partnership" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 bg-gradient-to-r from-sky-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
        <h2 class="text-base font-bold text-slate-900 sm:text-lg">Arbitrage partnership</h2>
        <p class="mt-1 text-xs text-slate-600 sm:text-sm">How your money is working with Oneyard.</p>
    </div>

    <div class="grid gap-3 p-4 sm:grid-cols-3 sm:gap-4 sm:p-6">
        <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
            <p class="text-xs font-bold text-emerald-700">Earning now</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-950">{{ $money($pp['counted']) }}</p>
        </div>
        <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-4">
            <p class="text-xs font-bold text-amber-700">Starts earning next cycle</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-amber-950">{{ $money($pp['later']) }}</p>
        </div>
        <div class="rounded-xl border border-sky-100 bg-sky-50/60 p-4">
            <p class="text-xs font-bold text-sky-700">Earned to date</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-sky-950">{{ $money($pp['earned']) }}</p>
        </div>
    </div>

    <div class="grid gap-3 px-4 pb-4 sm:grid-cols-2 sm:px-6 sm:pb-6">
        <a href="{{ route('arbitrage.partner.show') }}" class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-4 text-sm font-semibold text-indigo-800 hover:border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-400">
            Arbitrage: deposits, credits and details &rarr;
        </a>
        <a href="{{ route('wallet.index') }}" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm font-semibold text-slate-800 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-slate-400">
            My Wallet: balance and withdrawals &rarr;
        </a>
    </div>

    @include('arbitrage.partner.expected', ['counted' => $pp['counted']])
    @include('arbitrage.partner.explainer')
</section>
@endcan
