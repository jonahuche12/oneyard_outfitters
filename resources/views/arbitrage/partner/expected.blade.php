@php
    $exp = \App\Support\Arbitrage\ArbitrageExpectedReturn::forUser(auth()->user(), $counted);
    $money = fn ($v) => '₦'.number_format((float) $v, 2);

    $icons = [
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'calendar' => '<path d="M3 4h18v17H3zM8 2v4M16 2v4M3 9h18"/>',
        'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );
@endphp
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" id="expected-return">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-sky-50 px-4 py-4 sm:px-6">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">{{ $ico('target') }}</span>
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Capital deployed this cycle</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Your capital in this cycle and an estimate of its return.</p>
        </div>
    </div>

    <div class="p-4 sm:p-6">
        <div class="grid gap-3 sm:grid-cols-3 sm:gap-4">
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('layers', 'h-4 w-4') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Your capital in this cycle</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-indigo-950 sm:text-xl">{{ $money($exp['counted']) }}</p>
                </div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">{{ $ico('trend', 'h-4 w-4') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Expected return this cycle (estimate)</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950 sm:text-xl">
                        {{ $exp['available'] ? $exp['cycle_percent'].'%' : '—' }}
                        @if ($exp['available'])<span class="block text-xs font-normal text-emerald-800 sm:text-sm">about {{ $money($exp['cycle_amount']) }}</span>@endif
                    </p>
                </div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700">{{ $ico('calendar', 'h-4 w-4') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Yearly rate at that pace (estimate)</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-violet-950 sm:text-xl">{{ $exp['available'] ? $exp['annual_percent'].'%' : '—' }}</p>
                </div>
            </div>
        </div>

        <p class="mt-4 flex items-start gap-2 rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
            {{ $ico('info', 'mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400') }}
            <span class="min-w-0">
                @if ($exp['available'])
                    Worked out from your own credits over your last {{ $exp['cycles'] }} cycle(s), weighted by the principal you had and the days each cycle ran.
                    @if ($exp['capped']) The yearly figure is limited to the company's yearly return limit. @endif
                @else
                    Not enough history yet. An estimate appears after your first credited cycle.
                @endif
                This is an estimate from past cycles, not a forecast or a promise. A cycle can pay nothing.
            </span>
        </p>
    </div>
</section>