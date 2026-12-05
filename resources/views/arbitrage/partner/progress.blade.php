@php
    $done = count($cycle['days']);
    $size = (int) $cycle['size'];
    $pct = $size > 0 ? min(100, (int) round($done / $size * 100)) : 0;
    $base = $position['total'];
    $returnPct = bccomp($base, '0', 2) > 0
        ? number_format((float) bcdiv(bcmul($position['earned'], '100', 6), $base, 6), 2)
        : null;
@endphp
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-lg font-semibold text-slate-900">How your money is working</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Earning now</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">₦{{ number_format((float) $position['counted'], 2) }}</p>
        </div>
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Starts earning next cycle</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">₦{{ number_format((float) $position['later'], 2) }}</p>
        </div>
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Earned so far, as a share of principal</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ $returnPct === null ? '—' : $returnPct.'%' }}</p>
        </div>
    </div>

    <div class="mt-5">
        <div class="flex items-center justify-between text-sm text-slate-600">
            <span>Current cycle progress</span>
            <span>{{ $done }} of {{ $size }} business days complete</span>
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-2 rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
        </div>
        <p class="mt-2 text-xs text-slate-500">The share for this cycle is credited to your wallet once the cycle is complete and finalized.</p>
    </div>
</div>
@include('arbitrage.partner.explainer')
