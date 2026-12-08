@php
    $done = count($cycle['days']);
    $size = (int) $cycle['size'];
    $pct = $size > 0 ? min(100, (int) round($done / $size * 100)) : 0;
    $base = $position['total'];
    $returnPct = bccomp($base, '0', 2) > 0
        ? number_format((float) bcdiv(bcmul($position['earned'], '100', 6), $base, 6), 2)
        : null;

    $icons = [
        'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'percent' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'cash' => '<path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );
@endphp
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">{{ $ico('trend') }}</span>
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">How your money is working</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">What is earning now and how the current cycle is going.</p>
        </div>
    </div>

    <div class="p-4 sm:p-6">
        <div class="grid gap-3 sm:grid-cols-3 sm:gap-4">
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">{{ $ico('cash', 'h-4 w-4') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Earning now</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950 sm:text-xl">₦{{ number_format((float) $position['counted'], 2) }}</p>
                </div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700">{{ $ico('clock', 'h-4 w-4') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Starts earning next cycle</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-sky-950 sm:text-xl">₦{{ number_format((float) $position['later'], 2) }}</p>
                </div>
            </div>
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700">{{ $ico('percent', 'h-4 w-4') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Earned so far, as a share of principal</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-violet-950 sm:text-xl">{{ $returnPct === null ? '—' : $returnPct.'%' }}</p>
                </div>
            </div>
        </div>

        <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-sm text-slate-700">
                <span class="font-semibold">Current cycle progress</span>
                <span class="text-xs text-slate-600 sm:text-sm">{{ $done }} of {{ $size }} business days complete</span>
            </div>
            <div class="mt-2.5 h-2.5 overflow-hidden rounded-full bg-slate-200"
                 role="progressbar" aria-label="Current cycle progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
                <div class="h-2.5 rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
            </div>
            <p class="mt-2.5 flex items-start gap-2 text-xs text-slate-500">
                {{ $ico('info', 'mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400') }}
                <span>The share for this cycle is credited to your wallet once the cycle is complete and finalized.</span>
            </p>
        </div>
    </div>
</section>
@include('arbitrage.partner.explainer')