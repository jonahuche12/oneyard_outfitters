@if (! empty($dailyReserve))
    @php
        $live = $dailyReserve['live'];
        $soFar = ($live && $live['applies']) ? number_format((float) $live['amount'], 2) : null;
        $waiting = (float) $dailyReserve['pending_total'];
        $confirmed = (float) ($dailyReserve['confirmed_total'] ?? 0);
    @endphp
    <div data-reserve-badges class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4 py-2.5 sm:px-6">
        <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Reserve</span>
        @if ($soFar !== null)
            <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-800 ring-1 ring-inset ring-indigo-200">
                {{ $live && ! empty($live['closed']) ? 'Today' : 'So far' }} ₦{{ $soFar }}
            </span>
        @endif
        @if ($waiting > 0)
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                Waiting ₦{{ number_format($waiting, 2) }}
            </span>
        @endif
        @if ($confirmed > 0)
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">
                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                Confirmed ₦{{ number_format($confirmed, 2) }}
            </span>
        @endif
        @if ($soFar === null && $waiting <= 0 && $confirmed <= 0)
            <span class="text-xs text-slate-400">None yet</span>
        @endif
    </div>
@endif
