@php
    $reserveRows = \App\Models\StoreDailyReserve::query()
        ->where('store_id', $store->id)
        ->orderByDesc('business_date')
        ->limit(7)
        ->get();

    $reserveWaiting = '0.00';

    foreach ($reserveRows as $reserveRow) {
        if ($reserveRow->isPending()) {
            $reserveWaiting = bcadd($reserveWaiting, (string) $reserveRow->amount, 2);
        }
    }
@endphp

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" data-store-reserve-panel>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-white to-slate-50 px-4 py-4 sm:px-6">
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Daily reserve</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                {{ rtrim(rtrim(number_format((float) config('stores.daily_reserve_rate', 0.01) * 100, 2), '0'), '.') }}% of every sale is set aside after the day closes. Finance transfers and confirms it.
            </p>
        </div>
        @can('viewAny', \App\Models\StoreDailyReserve::class)
            <a href="{{ route('store-reserves.index') }}" class="inline-flex min-h-10 items-center rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white transition hover:bg-emerald-700">Confirm transfers</a>
        @endcan
    </div>

    @if ($reserveRows->isEmpty())
        <p class="px-4 py-6 text-center text-sm text-slate-500 sm:px-6">No reserve yet. It appears when a day with sales is closed.</p>
    @else
        <div class="border-b border-slate-100 px-4 py-3 text-sm text-slate-700 sm:px-6">
            Waiting for transfer: <span class="font-bold tabular-nums text-slate-950">₦{{ number_format((float) $reserveWaiting, 2) }}</span>
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach ($reserveRows as $reserveRow)
                <li class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900">{{ $reserveRow->business_date->format('l, j M Y') }}</p>
                        <p class="text-xs text-slate-500">{{ $reserveRow->sales_count }} {{ $reserveRow->sales_count === 1 ? 'sale' : 'sales' }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-sm font-bold tabular-nums text-slate-950">₦{{ number_format((float) $reserveRow->amount, 2) }}</p>
                        @if ($reserveRow->isPending())
                            <span class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Awaiting transfer</span>
                        @else
                            <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Confirmed</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
