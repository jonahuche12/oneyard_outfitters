@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
    $trail = $funds['trailing'];

    $icons = [
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'map' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );
@endphp

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" id="where-the-funds-are">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">{{ $ico('map') }}</span>
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Where the funds are</h2>
            <p class="mt-0.5 text-xs leading-relaxed text-slate-500 sm:text-sm">
                Partner money is pooled with the company's capital and used to buy and sell stock. It is not held in a separate account for you.
                Below is what your own principal has earned in each cycle.
            </p>
        </div>
    </div>

    <div class="px-4 pt-4 sm:px-6 sm:pt-5">
        <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">{{ $ico('trend', 'h-4 w-4') }}</span>
            What each cycle paid
        </h3>
    </div>

    @if ($funds['history'] === [])
        <div class="p-4 sm:p-6">
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">{{ $ico('inbox', 'h-6 w-6') }}</span>
                <p class="mt-3 text-sm font-bold text-slate-700">No cycle has been finalized yet.</p>
            </div>
        </div>
    @else
        {{-- Mobile cards --}}
        <div class="space-y-3 p-3 md:hidden">
            @foreach ($funds['history'] as $row)
                <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-slate-900">Cycle #{{ $row['cycle_number'] }}</h4>
                            <p class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($row['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($row['to'])->format('d M Y') }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-violet-700 ring-1 ring-inset ring-violet-200">
                            {{ $row['annualised'] === null ? '—' : $row['annualised'].'%' }} <span class="font-normal">annualised</span>
                        </span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2.5">
                        <div class="min-w-0 rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                            <p class="text-xs font-semibold text-indigo-700">Your principal counted</p>
                            <p class="mt-1 break-words text-sm font-bold tabular-nums text-indigo-950">{{ $money($row['principal']) }}</p>
                        </div>
                        <div class="min-w-0 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                            <p class="text-xs font-semibold text-emerald-700">You were credited</p>
                            <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-950">{{ $money($row['credited']) }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Table --}}
        <div class="mt-3 hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                    <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Cycle</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-indigo-700">Your principal counted</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-emerald-700">You were credited</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-violet-700">Annualised</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($funds['history'] as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-900">#{{ $row['cycle_number'] }}<span class="block text-xs font-normal text-slate-500">{{ \Carbon\Carbon::parse($row['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($row['to'])->format('d M Y') }}</span></td>
                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $money($row['principal']) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $money($row['credited']) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $row['annualised'] === null ? '—' : $row['annualised'].'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-4 text-sm text-slate-600 sm:px-6">
        @if ($trail['annualised'] === null)
            No weekly credits yet, so there is no yearly figure to show.
        @else
            Over the last {{ $trail['cycles'] }} cycle(s) ({{ $trail['days'] }} days) you were credited {{ $money($trail['credited']) }},
            about {{ $trail['annualised'] }}% a year on your principal so far.
        @endif
        <p class="mt-3 flex items-start gap-2 text-xs text-slate-500">
            {{ $ico('info', 'mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400') }}
            <span class="min-w-0">This is what happened, not a forecast. Returns vary with company profit, can be nothing in a loss week, and are not guaranteed.</span>
        </p>
    </div>
</section>