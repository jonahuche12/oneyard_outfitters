@if (! empty($dailyReserve))
    @php $live = $dailyReserve['live']; @endphp
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold text-slate-900">Daily reserve</h2>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Each sale sets aside {{ rtrim(rtrim(number_format((float) config('stores.daily_reserve_rate', 0.01) * 100, 2), '0'), '.') }}% of its total. Finance transfers it after the day is closed.
            </p>
        </div>

        <div class="grid gap-3 p-4 sm:grid-cols-2 sm:p-6">
            <div class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-4">
                <p class="text-xs font-bold text-indigo-700">{{ $live && ! empty($live['closed']) ? 'Reserve for today (day closed)' : 'Reserve so far today' }}</p>
                @if ($live && $live['applies'])
                    <p class="mt-1 text-xl font-bold text-indigo-950">₦{{ number_format((float) $live['amount'], 2) }}</p>
                    <p class="mt-1 text-xs text-slate-600">
                        From ₦{{ number_format((float) $live['sales_total'], 2) }} across {{ $live['sales_count'] }} {{ \Illuminate\Support\Str::plural('sale', $live['sales_count']) }}
                    </p>
                @else
                    <p class="mt-1 text-sm text-slate-600">{{ $live ? 'No reserve applies to today.' : 'The business day has not been opened.' }}</p>
                @endif
            </div>

            <div class="rounded-xl border border-amber-100 bg-amber-50/50 p-4">
                <p class="text-xs font-bold text-amber-700">Waiting for transfer</p>
                <p class="mt-1 text-xl font-bold text-amber-950">₦{{ number_format((float) $dailyReserve['pending_total'], 2) }}</p>
                <p class="mt-1 text-xs text-slate-600">Closed days not yet confirmed by finance.</p>
            </div>
        </div>

        @if ($dailyReserve['recent']->isNotEmpty())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-6">
                <h3 class="text-sm font-bold text-slate-900">Recent days</h3>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">
                    @foreach ($dailyReserve['recent'] as $reserve)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span class="text-slate-700">{{ $reserve->business_date->format('D, d M Y') }}</span>
                            <span class="font-semibold tabular-nums text-slate-900">₦{{ number_format((float) $reserve->amount, 2) }}</span>
                            @if ($reserve->isPending())
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">Pending</span>
                            @else
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Confirmed</span>
                                <span class="w-full break-words text-xs text-slate-500">{{ $reserve->account }} · Ref {{ $reserve->reference }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
@endif
