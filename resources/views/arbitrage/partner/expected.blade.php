@php
    $exp = \App\Support\Arbitrage\ArbitrageExpectedReturn::forUser(auth()->user(), $counted);
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
@endphp
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" id="expected-return">
    <h2 class="text-lg font-semibold text-slate-900">Capital deployed this cycle</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Your capital in this cycle</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ $money($exp['counted']) }}</p>
        </div>
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Expected return this cycle (estimate)</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">
                {{ $exp['available'] ? $exp['cycle_percent'].'%' : '—' }}
                @if ($exp['available'])<span class="text-sm font-normal text-slate-500">about {{ $money($exp['cycle_amount']) }}</span>@endif
            </p>
        </div>
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Yearly rate at that pace (estimate)</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ $exp['available'] ? $exp['annual_percent'].'%' : '—' }}</p>
        </div>
    </div>
    <p class="mt-3 text-xs text-slate-500">
        @if ($exp['available'])
            Worked out from your own credits over your last {{ $exp['cycles'] }} cycle(s), weighted by the principal you had and the days each cycle ran.
            @if ($exp['capped']) The yearly figure is limited to the company's yearly return limit. @endif
        @else
            Not enough history yet. An estimate appears after your first credited cycle.
        @endif
        This is an estimate from past cycles, not a forecast or a promise. A cycle can pay nothing.
    </p>
</div>
