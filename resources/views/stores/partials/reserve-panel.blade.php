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

    // Presentation only: choose the tile colour from the total already computed above.
    $reserveHasWaiting = bccomp($reserveWaiting, '0', 2) > 0;
@endphp

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" data-store-reserve-panel>
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-white to-slate-50 px-4 py-4 sm:px-6 sm:py-5">
        <div class="flex min-w-0 flex-1 items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="M12 8v8M14.5 10c0-.8-1.1-1.5-2.5-1.5s-2.5.7-2.5 1.5 1.1 1.5 2.5 1.5 2.5.7 2.5 1.5-1.1 1.5-2.5 1.5"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Daily reserve</h2>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    {{ rtrim(rtrim(number_format((float) config('stores.daily_reserve_rate', 0.01) * 100, 2), '0'), '.') }}% of every sale is set aside after the day closes. Finance transfers and confirms it.
                </p>
            </div>
        </div>
        @can('viewAny', \App\Models\StoreDailyReserve::class)
            <a href="{{ route('store-reserves.index') }}" class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300 sm:w-auto sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                Confirm transfers
            </a>
        @endcan
    </div>

    @if ($reserveRows->isEmpty())
        {{-- Empty state --}}
        <div class="p-4 sm:p-6">
            <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-8 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/></svg>
                </span>
                <p class="mt-3 text-sm font-bold text-slate-700">No reserve yet</p>
                <p class="mt-1 text-xs text-slate-500">It appears when a day with sales is closed.</p>
            </div>
        </div>
    @else
        <div class="space-y-4 px-4 py-4 sm:px-6 sm:py-5">
            {{-- Waiting total --}}
            <div class="flex items-center justify-between gap-3 rounded-xl border p-3 shadow-sm sm:p-4 {{ $reserveHasWaiting ? 'border-amber-100 bg-gradient-to-br from-amber-50 to-white' : 'border-emerald-100 bg-gradient-to-br from-emerald-50 to-white' }}">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $reserveHasWaiting ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <p class="text-xs font-bold {{ $reserveHasWaiting ? 'text-amber-700' : 'text-emerald-700' }} sm:text-sm">Waiting for transfer</p>
                </div>
                <p class="shrink-0 text-lg font-bold tabular-nums tracking-tight sm:text-xl {{ $reserveHasWaiting ? 'text-amber-950' : 'text-emerald-950' }}">₦{{ number_format((float) $reserveWaiting, 2) }}</p>
            </div>

            {{-- Recent reserves --}}
            <div>
                <div class="mb-2 flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Recent days</p>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 4h18v17H3zM8 2v4M16 2v4M3 9h18"/></svg>{{ $reserveRows->count() }} {{ \Illuminate\Support\Str::plural('record', $reserveRows->count()) }}
                    </span>
                </div>

                <ul class="space-y-2">
                    @foreach ($reserveRows as $reserveRow)
                        <li class="flex items-center justify-between gap-3 rounded-xl border p-3 transition sm:p-4 {{ $reserveRow->isPending() ? 'border-amber-100 bg-amber-50/50 hover:border-amber-200' : 'border-slate-200 bg-white hover:bg-slate-50/70' }}">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $reserveRow->isPending() ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    @if ($reserveRow->isPending())
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    @else
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-semibold text-slate-900">{{ $reserveRow->business_date->format('l, j M Y') }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $reserveRow->sales_count }} {{ $reserveRow->sales_count === 1 ? 'sale' : 'sales' }}</p>
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-bold tabular-nums text-slate-950 sm:text-base">₦{{ number_format((float) $reserveRow->amount, 2) }}</p>
                                @if ($reserveRow->isPending())
                                    <span class="mt-1 inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Awaiting transfer</span>
                                @else
                                    <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Confirmed</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</section>