@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $date = fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y');

    $icons = [
        'pool' => '<path d="M12 3c3 4 6 6.5 6 10a6 6 0 0 1-12 0c0-3.5 3-6 6-10Z"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'vault' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M12 9v-2M12 17v-2M9 12H7M17 12h-2"/>',
        'calendar' => '<path d="M3 4h18v17H3zM8 2v4M16 2v4M3 9h18"/>',
        'store' => '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/>',
        'calc' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h.01M12 12h.01M16 12h.01M8 16h.01M12 16h.01M16 16h.01"/>',
        'alert' => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );
    $dlRow = 'flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4 sm:px-6';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-[#102a43] px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    {{ $ico('pool', 'h-3.5 w-3.5') }}
                    Arbitrage · Finance
                </span>
                @if ($cycle['ready'])
                    <span class="rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold text-emerald-300 sm:text-xs">Cycle #{{ $cycle['cycle_number'] }} ready</span>
                @else
                    <span class="rounded-full bg-amber-400/15 px-2.5 py-1 text-[10px] font-bold text-amber-300 sm:text-xs">Cycle #{{ $cycle['cycle_number'] }} in progress</span>
                @endif
            </div>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Arbitrage weekly pool</h1>
            <p class="mt-2 max-w-3xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                Each cycle is 6 business days. The pool is 5% of the combined net profit of all stores (a loss in one store reduces the total;
                a loss week pays nothing) and is shared by partners in proportion to the principal they held when the cycle started.
            </p>
        </div>
    </section>

    {{-- Key figures --}}
    <div class="grid gap-3 sm:grid-cols-3 sm:gap-4">
        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('layers') }}</span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Principal owed to partners</p>
                <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-indigo-950 sm:text-xl">{{ $naira($principalOwed) }}</p>
                <p class="mt-1 text-xs text-indigo-800">{{ $activePartners }} active partner(s). Guaranteed.</p>
            </div>
        </div>
        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">{{ $ico('vault') }}</span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Company reserve (pool remainders)</p>
                <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950 sm:text-xl">{{ $naira($companyReserve) }}</p>
            </div>
        </div>
        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-3 shadow-sm sm:p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-200/70 text-slate-700">{{ $ico('calendar') }}</span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Next cycle</p>
                <p class="mt-1 text-lg font-bold tracking-tight text-slate-950 sm:text-xl">#{{ $cycle['cycle_number'] }}</p>
                <p class="mt-1 text-xs text-slate-600">{{ count($cycle['days']) }} of {{ $cycle['size'] }} business days closed</p>
            </div>
        </div>
    </div>

    @if (! $cycle['ready'])
        <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-700 shadow-sm sm:p-5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">{{ $ico('clock', 'h-4 w-4') }}</span>
            <p class="min-w-0 pt-1.5">
                The next cycle is not complete yet: {{ count($cycle['days']) }} of {{ $cycle['size'] }} business days closed.
                A business day counts once at least one store has opened and closed it.
            </p>
        </div>
    @else
        {{-- Cycle preview --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">{{ $ico('store') }}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Cycle #{{ $cycle['cycle_number'] }} preview</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">{{ $date($cycle['from']) }} to {{ $date($cycle['to']) }}</p>
                </div>
            </div>

            {{-- Mobile store cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @forelse ($calculation['stores'] as $row)
                    <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="min-w-0 break-words text-sm font-bold text-slate-900">{{ $row['store_name'] }}</h3>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $row['closed_days'] }} closed days</span>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-2.5 text-xs">
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                <dt class="font-semibold text-slate-500">Revenue</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums text-slate-900">{{ $naira($row['revenue']) }}</dd>
                            </div>
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                <dt class="font-semibold text-slate-500">Collected margin</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums text-slate-900">{{ $naira($row['collected_margin']) }}</dd>
                            </div>
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                <dt class="font-semibold text-slate-500">Operating expenses</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums text-slate-900">{{ $naira($row['operating_expenses']) }}</dd>
                            </div>
                            <div class="min-w-0 rounded-lg border {{ bccomp($row['net_profit'], '0', 2) < 0 ? 'border-rose-100 bg-rose-50/70' : 'border-emerald-100 bg-emerald-50/70' }} p-2.5">
                                <dt class="font-semibold {{ bccomp($row['net_profit'], '0', 2) < 0 ? 'text-rose-700' : 'text-emerald-700' }}">Net profit</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums {{ bccomp($row['net_profit'], '0', 2) < 0 ? 'text-rose-700' : 'text-emerald-900' }}">{{ $naira($row['net_profit']) }}</dd>
                            </div>
                        </dl>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-500">No store closed a day in this cycle.</p>
                @endforelse

                <div class="space-y-2 rounded-xl border border-slate-200 bg-white p-3 text-sm shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="font-semibold text-slate-700">Total net profit</span>
                        <span class="font-bold tabular-nums text-slate-900">{{ $naira($calculation['total_net_profit']) }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-t border-slate-100 pt-2">
                        <span class="min-w-0 font-semibold text-slate-700">Pool ({{ rtrim(rtrim(number_format((float) $calculation['rate'] * 100, 2), '0'), '.') }}% of the total, nothing in a loss week)</span>
                        <span class="shrink-0 font-bold tabular-nums text-emerald-800">{{ $naira($calculation['pool_amount']) }}</span>
                    </div>
                </div>
            </div>

            {{-- Desktop store table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Store</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Closed days</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right">Revenue</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right">Collected margin</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right">Operating expenses</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-emerald-700">Net profit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($calculation['stores'] as $row)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $row['store_name'] }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-700">{{ $row['closed_days'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($row['revenue']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($row['collected_margin']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($row['operating_expenses']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums {{ bccomp($row['net_profit'], '0', 2) < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $naira($row['net_profit']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-4 text-slate-500">No store closed a day in this cycle.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 text-sm">
                        <tr>
                            <td class="px-5 py-3 font-medium" colspan="5">Total net profit</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums">{{ $naira($calculation['total_net_profit']) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium" colspan="5">Pool ({{ rtrim(rtrim(number_format((float) $calculation['rate'] * 100, 2), '0'), '.') }}% of the total, nothing in a loss week)</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-emerald-800">{{ $naira($calculation['pool_amount']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- Partner shares --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">{{ $ico('users') }}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Partner shares</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Based on principal confirmed before {{ $date($cycle['from']) }}. Total principal counted: {{ $naira($allocation['total_principal']) }}.
                    </p>
                </div>
            </div>

            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @forelse ($allocation['shares'] as $share)
                    <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <h3 class="break-words text-sm font-bold text-slate-900">
                            {{ $share['name'] }}
                            @if (! $share['is_active'])
                                <span class="ml-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">inactive, still credited</span>
                            @endif
                        </h3>
                        <div class="mt-3 grid grid-cols-2 gap-2.5">
                            <div class="min-w-0 rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                <p class="text-xs font-semibold text-indigo-700">Principal counted</p>
                                <p class="mt-1 break-words text-sm font-bold tabular-nums text-indigo-950">{{ $naira($share['principal']) }}</p>
                            </div>
                            <div class="min-w-0 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                <p class="text-xs font-semibold text-emerald-700">Share</p>
                                <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-950">{{ $naira($share['amount']) }}</p>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-500">No partner held principal when this cycle started.</p>
                @endforelse

                <div class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 text-sm shadow-sm">
                    <span class="min-w-0 font-semibold text-slate-700">Remainder to the company reserve</span>
                    <span class="shrink-0 font-bold tabular-nums text-slate-900">{{ $naira($allocation['remainder']) }}</span>
                </div>
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Partner</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-indigo-700">Principal counted</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-emerald-700">Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($allocation['shares'] as $share)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium text-slate-900">
                                    {{ $share['name'] }}
                                    @if (! $share['is_active'])
                                        <span class="ml-2 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">inactive, still credited</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($share['principal']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($share['amount']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-4 text-slate-500">No partner held principal when this cycle started.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 text-sm">
                        <tr>
                            <td class="px-5 py-3 font-medium" colspan="2">Remainder to the company reserve</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums">{{ $naira($allocation['remainder']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    @endif

    @if (! empty($calculation['rules_version']))
        @php
            $limitLabels = [
                'rate' => 'the profit share',
                'cap' => 'the yearly return cap',
                'debts' => 'overdue debts (nothing left to share)',
                'no_profit' => 'no profit in this cycle',
            ];
            $cover = $calculation['cover'];
            $ratePct = rtrim(rtrim(number_format((float) $calculation['rate'] * 100, 2), '0'), '.');
            $capPct = rtrim(rtrim(number_format((float) $calculation['annual_cap'] * 100, 2), '0'), '.');
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-violet-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">{{ $ico('calc') }}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">How the pool is worked out</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Unsold stock is not profit. It only counts as cover for debts and partner principal.</p>
                </div>
            </div>
            <dl class="divide-y divide-slate-100 text-sm text-slate-700">
                <div class="{{ $dlRow }}"><dt>Net profit of all stores</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $naira($calculation['total_net_profit']) }}</dd></div>
                <div class="{{ $dlRow }}"><dt>Overdue unpaid debts at the end of the cycle</dt><dd class="shrink-0 font-semibold tabular-nums text-rose-700">− {{ $naira($calculation['overdue_debts']) }}</dd></div>
                <div class="{{ $dlRow }}"><dt>Profit after debts</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $naira($calculation['profit_after_debts']) }}</dd></div>
                <div class="{{ $dlRow }}"><dt>Partner share ({{ $ratePct }}% of that)</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $naira($calculation['pool_before_cap']) }}</dd></div>
                <div class="{{ $dlRow }}">
                    <dt>Return cap ({{ $naira($calculation['principal_at_start']) }} principal × {{ $capPct }}% a year × {{ $calculation['elapsed_days'] }} days ÷ 365)</dt>
                    <dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $naira($calculation['return_cap']) }}</dd>
                </div>
                <div class="{{ $dlRow }} bg-emerald-50/60">
                    <dt class="font-semibold">Pool payable (limited by {{ $limitLabels[$calculation['limited_by']] ?? $calculation['limited_by'] }})</dt>
                    <dd class="shrink-0 font-bold tabular-nums text-emerald-900">{{ $naira($calculation['pool_amount']) }}</dd>
                </div>
                @if (bccomp($calculation['excess_amount'], '0', 2) > 0)
                    <div class="{{ $dlRow }}"><dt>Kept by the company because of the cap</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $naira($calculation['excess_amount']) }}</dd></div>
                @endif
                <div class="{{ $dlRow }}">
                    <dt>Annualised return on principal for this cycle</dt>
                    <dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $calculation['annualised_return_percent'] === null ? '—' : $calculation['annualised_return_percent'].'%' }}</dd>
                </div>
                <div class="px-4 py-3 sm:px-6">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                        <dt>Cover (assets ÷ debts plus partner principal)</dt>
                        <dd class="shrink-0 font-semibold tabular-nums {{ $cover['meets_threshold'] ? 'text-slate-900' : 'text-amber-700' }}">
                            {{ $cover['cover_ratio'] === null ? '—' : number_format((float) $cover['cover_ratio'], 2).'×' }}
                            (minimum {{ number_format((float) $cover['threshold'], 2) }}×)
                        </dd>
                    </div>
                    <p class="mt-2 rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                        Assets {{ $naira($cover['assets']) }} = stock at cost {{ $naira($cover['stock']) }} + unpaid sales {{ $naira($cover['sale_receivables']) }}
                        + credit owed {{ $naira($cover['credit_receivables']) }} + counted cash {{ $naira($cover['cash']) }}.
                        Liabilities {{ $naira($cover['liabilities']) }} = debts {{ $naira($cover['debts']) }} + principal {{ $naira($cover['principal']) }}.
                        Stock, receivables and cash are today's figures, not the cycle's.
                    </p>
                </div>
            </dl>
        </section>
    @endif

    @isset($calculation['expense_summary'])
        @php
            $xs = $calculation['expense_summary'];
            $xe = $calculation['expense_effect'] ?? null;
            $xCategories = $xs['by_category'];
            arsort($xCategories);
            $xMargin = $xs['collected_margin'];
            $xShare = fn ($amount) => bccomp($xMargin, '0', 2) > 0
                ? number_format((float) bcmul(bcdiv((string) $amount, $xMargin, 6), '100', 4), 1).'%'
                : '—';
            $xNon = \App\Models\StoreExpense::NON_OPERATING_CATEGORIES;
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-amber-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">{{ $ico('calc') }}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">How expenses affect the pool</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Running costs reduce profit. Goods purchases and debt repayments are not running costs and are left out.</p>
                </div>
            </div>

            <dl class="divide-y divide-slate-100 text-sm text-slate-700">
                <div class="{{ $dlRow }}"><dt>Margin on money collected (all stores)</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-900">{{ $naira($xs['collected_margin']) }}</dd></div>
                <div class="{{ $dlRow }}"><dt>Running costs counted against profit</dt><dd class="shrink-0 font-semibold tabular-nums text-rose-700">− {{ $naira($xs['operating']) }}</dd></div>
                <div class="{{ $dlRow }} bg-slate-50/60"><dt class="font-semibold">Net profit of all stores</dt><dd class="shrink-0 font-bold tabular-nums text-slate-900">{{ $naira($calculation['total_net_profit']) }}</dd></div>
                <div class="{{ $dlRow }}"><dt>Goods purchases (not counted)</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-500">{{ $naira($xs['goods_purchase']) }}</dd></div>
                <div class="{{ $dlRow }}"><dt>Debt repayments (not counted)</dt><dd class="shrink-0 font-semibold tabular-nums text-slate-500">{{ $naira($xs['debt_repayment']) }}</dd></div>
            </dl>

            @if ($xe)
                <p class="border-t border-slate-100 bg-amber-50/60 px-4 py-3 text-sm text-amber-950 sm:px-6">
                    @if (bccomp($xe['pool_reduction'], '0', 2) > 0)
                        Running costs reduced this pool by <span class="font-bold">{{ $naira($xe['pool_reduction']) }}</span>.
                        With no running costs the pool would have been {{ $naira($xe['pool_without_expenses']) }} instead of {{ $naira($calculation['pool_amount']) }}.
                    @elseif (bccomp($xe['operating_expenses'], '0', 2) > 0 && ($calculation['limited_by'] ?? null) === 'cap')
                        Running costs had no effect on this pool: the return cap applied.
                    @else
                        Running costs did not change this pool.
                    @endif
                </p>
            @endif

            @if ($xCategories !== [])
                <div class="overflow-x-auto border-t border-slate-100">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 sm:px-6">Category</th>
                                <th scope="col" class="px-4 py-3 text-right">Amount</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Of margin</th>
                                <th scope="col" class="px-4 py-3 sm:px-6">Treatment</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($xCategories as $category => $amount)
                                @php $isNon = in_array($category, $xNon, true); @endphp
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900 sm:px-6">{{ \Illuminate\Support\Str::headline($category) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $naira($amount) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-600">{{ $xShare($amount) }}</td>
                                    <td class="px-4 py-3 sm:px-6">
                                        @if ($isNon)
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">Not counted</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200">Counted</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="border-t border-slate-100 px-4 py-4 text-sm text-slate-500 sm:px-6">No expenses were recorded in this cycle.</p>
            @endif

            @if (count($calculation['stores']) > 0)
                <div class="overflow-x-auto border-t border-slate-100">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 sm:px-6">Store</th>
                                <th scope="col" class="px-4 py-3 text-right">Margin collected</th>
                                <th scope="col" class="px-4 py-3 text-right">Running costs</th>
                                <th scope="col" class="px-4 py-3 text-right">Net profit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($calculation['stores'] as $xRow)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900 sm:px-6">{{ $xRow['store_name'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $naira($xRow['collected_margin']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-rose-700">{{ $naira($xRow['operating_expenses']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ bccomp($xRow['net_profit'], '0', 2) < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $naira($xRow['net_profit']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endisset

    @if ($cycle['unclosed_in_span'] !== [])
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:p-5">
            <p class="flex items-center gap-2 font-bold">{{ $ico('alert', 'h-4 w-4 text-amber-600') }}Store days still open</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($cycle['unclosed_in_span'] as $open)
                    <li>{{ $storeNames[$open['store_id']] ?? 'Store #'.$open['store_id'] }}: {{ $date($open['business_date']) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($holds !== [])
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:p-5">
            <p class="flex items-center gap-2 font-bold">{{ $ico('lock', 'h-4 w-4 text-amber-600') }}This cycle is on hold</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($holds as $hold)
                    <li>{{ $holdLabels[$hold] ?? $hold }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($canFinalize && $cycle['ready'])
        @if ($actorHoldsPrincipal)
            <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700 sm:p-5">
                {{ $ico('lock', 'mt-0.5 h-4 w-4 shrink-0 text-slate-400') }}
                <p class="min-w-0">You hold principal in this cycle, so you cannot finalize it. Another finance user must do it.</p>
            </div>
        @elseif ($holds === [])
            <div>
                <button type="button" data-open-dialog="arbitrage-finalize-dialog"
                        class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                    {{ $ico('check', 'h-4 w-4') }}Finalize pool
                </button>
            </div>

            <dialog id="arbitrage-finalize-dialog"
                    @if ($errors->has('cover_ack_reason')) data-reopen @endif
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/50">
                <form method="POST" action="{{ route('arbitrage.pools.finalize') }}" data-submit-spinner>
                    @csrf
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">{{ $ico('check', 'h-4 w-4') }}</span>
                        <h2 class="text-base font-bold">Finalize cycle #{{ $cycle['cycle_number'] }}?</h2>
                    </div>
                    <div class="max-h-[60vh] space-y-3 overflow-y-auto p-5 text-sm text-slate-600">
                        @if (! empty($calculation['cover']) && ! $calculation['cover']['meets_threshold'])
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                                <p class="font-bold">Cover is below the minimum</p>
                                <p class="mt-1">
                                    Assets of {{ $naira($calculation['cover']['assets']) }} against {{ $naira($calculation['cover']['liabilities']) }} owed
                                    (debts plus partner principal) give a cover of
                                    {{ $calculation['cover']['cover_ratio'] === null ? '—' : number_format((float) $calculation['cover']['cover_ratio'], 2).'×' }};
                                    the minimum is {{ number_format((float) $calculation['cover']['threshold'], 2) }}×. To finalize anyway, say why.
                                </p>
                                <textarea name="cover_ack_reason" rows="3" maxlength="500" required
                                          placeholder="Reason (at least 10 characters)"
                                          aria-invalid="{{ $errors->has('cover_ack_reason') ? 'true' : 'false' }}"
                                          class="mt-2 block w-full rounded-lg border {{ $errors->has('cover_ack_reason') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-base text-slate-900 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500 sm:text-sm">{{ old('cover_ack_reason') }}</textarea>
                            </div>
                        @endif

                        <p>
                            This credits {{ $naira($allocation['distributed']) }} to partner wallets and moves
                            {{ $naira($allocation['remainder']) }} to the company reserve. It uses up these 6 business days.
                            It cannot be undone; corrections are made through wallet adjustments.
                        </p>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                        <button type="submit" data-loading-text="Finalizing..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                            Finalize pool
                        </button>
                    </div>
                </form>
            </dialog>
        @endif
    @endif

    {{-- Finalized cycles --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-amber-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">{{ $ico('history') }}</span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Finalized cycles</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Pools already credited to partners.</p>
            </div>
        </div>
        @if ($history->isEmpty())
            <div class="p-4 sm:p-6">
                <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">{{ $ico('inbox', 'h-6 w-6') }}</span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No cycle has been finalized yet.</p>
                </div>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @foreach ($history as $pool)
                    <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900">Cycle #{{ $pool->cycle->cycle_number }}</h3>
                                <p class="text-xs text-slate-500">{{ $pool->cycle->start_date->format('d M') }} – {{ $pool->cycle->end_date->format('d M Y') }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $pool->shares_count }} partners</span>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-2.5 text-xs">
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                <dt class="font-semibold text-slate-500">Net profit</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums text-slate-900">{{ $naira($pool->total_net_profit) }}</dd>
                            </div>
                            <div class="min-w-0 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                <dt class="font-semibold text-emerald-700">Pool</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums text-emerald-950">{{ $naira($pool->pool_amount) }}</dd>
                            </div>
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                <dt class="font-semibold text-slate-500">Remainder</dt>
                                <dd class="mt-0.5 break-words font-bold tabular-nums text-slate-900">{{ $naira($pool->remainder_amount) }}</dd>
                            </div>
                            <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                <dt class="font-semibold text-slate-500">Finalized by</dt>
                                <dd class="mt-0.5 break-words font-semibold text-slate-900">{{ $pool->finalizedBy->name }}<span class="block font-normal text-slate-500">{{ $pool->finalized_at->format('d M Y H:i') }}</span></dd>
                            </div>
                        </dl>
                    </article>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Cycle</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Period</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right">Net profit</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-emerald-700">Pool</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Partners</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right">Remainder</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3">Finalized by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($history as $pool)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-900">#{{ $pool->cycle->cycle_number }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ $pool->cycle->start_date->format('d M') }} – {{ $pool->cycle->end_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($pool->total_net_profit) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($pool->pool_amount) }}</td>
                                <td class="px-5 py-3 tabular-nums text-slate-700">{{ $pool->shares_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($pool->remainder_amount) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-800">{{ $pool->finalizedBy->name }}<span class="block text-xs text-slate-500">{{ $pool->finalized_at->format('d M Y H:i') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection