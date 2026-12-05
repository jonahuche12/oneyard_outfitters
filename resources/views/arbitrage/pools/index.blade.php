@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $date = fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y');
@endphp

<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Arbitrage weekly pool</h1>
        <p class="mt-1 text-sm text-slate-600">
            Each cycle is 6 business days. The pool is 5% of the combined net profit of all stores (a loss in one store reduces the total;
            a loss week pays nothing) and is shared by partners in proportion to the principal they held when the cycle started.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-indigo-700">Principal owed to partners</p>
            <p class="mt-2 text-2xl font-semibold text-indigo-950">{{ $naira($principalOwed) }}</p>
            <p class="mt-1 text-xs text-indigo-800">{{ $activePartners }} active partner(s). Guaranteed.</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-emerald-700">Company reserve (pool remainders)</p>
            <p class="mt-2 text-2xl font-semibold text-emerald-950">{{ $naira($companyReserve) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Next cycle</p>
            <p class="mt-2 text-2xl font-semibold text-slate-950">#{{ $cycle['cycle_number'] }}</p>
            <p class="mt-1 text-xs text-slate-600">{{ count($cycle['days']) }} of {{ $cycle['size'] }} business days closed</p>
        </div>
    </div>

    @if (! $cycle['ready'])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-700 shadow-sm">
            The next cycle is not complete yet: {{ count($cycle['days']) }} of {{ $cycle['size'] }} business days closed.
            A business day counts once at least one store has opened and closed it.
        </div>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-slate-900">Cycle #{{ $cycle['cycle_number'] }} preview</h2>
                <p class="text-sm text-slate-500">{{ $date($cycle['from']) }} to {{ $date($cycle['to']) }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Store</th>
                            <th class="px-5 py-3">Closed days</th>
                            <th class="px-5 py-3">Revenue</th>
                            <th class="px-5 py-3">Collected margin</th>
                            <th class="px-5 py-3">Operating expenses</th>
                            <th class="px-5 py-3">Net profit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($calculation['stores'] as $row)
                            <tr>
                                <td class="px-5 py-3">{{ $row['store_name'] }}</td>
                                <td class="px-5 py-3">{{ $row['closed_days'] }}</td>
                                <td class="px-5 py-3">{{ $naira($row['revenue']) }}</td>
                                <td class="px-5 py-3">{{ $naira($row['collected_margin']) }}</td>
                                <td class="px-5 py-3">{{ $naira($row['operating_expenses']) }}</td>
                                <td class="px-5 py-3 font-medium {{ bccomp($row['net_profit'], '0', 2) < 0 ? 'text-rose-700' : '' }}">{{ $naira($row['net_profit']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-4 text-slate-500">No store closed a day in this cycle.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 text-sm">
                        <tr>
                            <td class="px-5 py-3 font-medium" colspan="5">Total net profit</td>
                            <td class="px-5 py-3 font-semibold">{{ $naira($calculation['total_net_profit']) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium" colspan="5">Pool ({{ rtrim(rtrim(number_format((float) $calculation['rate'] * 100, 2), '0'), '.') }}% of the total, nothing in a loss week)</td>
                            <td class="px-5 py-3 font-semibold">{{ $naira($calculation['pool_amount']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-slate-900">Partner shares</h2>
                <p class="text-sm text-slate-500">
                    Based on principal confirmed before {{ $date($cycle['from']) }}. Total principal counted: {{ $naira($allocation['total_principal']) }}.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Partner</th>
                            <th class="px-5 py-3">Principal counted</th>
                            <th class="px-5 py-3">Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($allocation['shares'] as $share)
                            <tr>
                                <td class="px-5 py-3">
                                    {{ $share['name'] }}
                                    @if (! $share['is_active'])
                                        <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">inactive, still credited</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">{{ $naira($share['principal']) }}</td>
                                <td class="px-5 py-3 font-medium">{{ $naira($share['amount']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-4 text-slate-500">No partner held principal when this cycle started.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 text-sm">
                        <tr>
                            <td class="px-5 py-3 font-medium" colspan="2">Remainder to the company reserve</td>
                            <td class="px-5 py-3 font-semibold">{{ $naira($allocation['remainder']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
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
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-slate-900">How the pool is worked out</h2>
                <p class="text-sm text-slate-500">Unsold stock is not profit. It only counts as cover for debts and partner principal.</p>
            </div>
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-4 px-5 py-3"><dt>Net profit of all stores</dt><dd class="font-medium">{{ $naira($calculation['total_net_profit']) }}</dd></div>
                <div class="flex justify-between gap-4 px-5 py-3"><dt>Overdue unpaid debts at the end of the cycle</dt><dd class="font-medium">− {{ $naira($calculation['overdue_debts']) }}</dd></div>
                <div class="flex justify-between gap-4 px-5 py-3"><dt>Profit after debts</dt><dd class="font-medium">{{ $naira($calculation['profit_after_debts']) }}</dd></div>
                <div class="flex justify-between gap-4 px-5 py-3"><dt>Partner share ({{ $ratePct }}% of that)</dt><dd class="font-medium">{{ $naira($calculation['pool_before_cap']) }}</dd></div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt>Return cap ({{ $naira($calculation['principal_at_start']) }} principal × {{ $capPct }}% a year × {{ $calculation['elapsed_days'] }} days ÷ 365)</dt>
                    <dd class="font-medium">{{ $naira($calculation['return_cap']) }}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt>Pool payable (limited by {{ $limitLabels[$calculation['limited_by']] ?? $calculation['limited_by'] }})</dt>
                    <dd class="font-semibold">{{ $naira($calculation['pool_amount']) }}</dd>
                </div>
                @if (bccomp($calculation['excess_amount'], '0', 2) > 0)
                    <div class="flex justify-between gap-4 px-5 py-3"><dt>Kept by the company because of the cap</dt><dd class="font-medium">{{ $naira($calculation['excess_amount']) }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt>Annualised return on principal for this cycle</dt>
                    <dd class="font-medium">{{ $calculation['annualised_return_percent'] === null ? '—' : $calculation['annualised_return_percent'].'%' }}</dd>
                </div>
                <div class="px-5 py-3">
                    <div class="flex justify-between gap-4">
                        <dt>Cover (assets ÷ debts plus partner principal)</dt>
                        <dd class="font-medium {{ $cover['meets_threshold'] ? '' : 'text-amber-700' }}">
                            {{ $cover['cover_ratio'] === null ? '—' : number_format((float) $cover['cover_ratio'], 2).'×' }}
                            (minimum {{ number_format((float) $cover['threshold'], 2) }}×)
                        </dd>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Assets {{ $naira($cover['assets']) }} = stock at cost {{ $naira($cover['stock']) }} + unpaid sales {{ $naira($cover['sale_receivables']) }}
                        + credit owed {{ $naira($cover['credit_receivables']) }} + counted cash {{ $naira($cover['cash']) }}.
                        Liabilities {{ $naira($cover['liabilities']) }} = debts {{ $naira($cover['debts']) }} + principal {{ $naira($cover['principal']) }}.
                        Stock, receivables and cash are today's figures, not the cycle's.
                    </p>
                </div>
            </dl>
        </div>
    @endif

    @if ($cycle['unclosed_in_span'] !== [])
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-medium">Store days still open</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($cycle['unclosed_in_span'] as $open)
                    <li>{{ $storeNames[$open['store_id']] ?? 'Store #'.$open['store_id'] }}: {{ $date($open['business_date']) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($holds !== [])
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-medium">This cycle is on hold</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($holds as $hold)
                    <li>{{ $holdLabels[$hold] ?? $hold }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($canFinalize && $cycle['ready'])
        @if ($actorHoldsPrincipal)
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 text-sm text-slate-700">
                You hold principal in this cycle, so you cannot finalize it. Another finance user must do it.
            </div>
        @elseif ($holds === [])
            <div>
                <button type="button" data-open-dialog="arbitrage-finalize-dialog"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Finalize pool
                </button>
            </div>

            <dialog id="arbitrage-finalize-dialog"
                    @if ($errors->has('cover_ack_reason')) data-reopen @endif
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('arbitrage.pools.finalize') }}" data-submit-spinner>
                    @csrf
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="text-base font-bold">Finalize cycle #{{ $cycle['cycle_number'] }}?</h2>
                    </div>
                    <div class="space-y-3 p-5 text-sm text-slate-600">
                        @if (! empty($calculation['cover']) && ! $calculation['cover']['meets_threshold'])
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                                <p class="font-medium">Cover is below the minimum</p>
                                <p class="mt-1">
                                    Assets of {{ $naira($calculation['cover']['assets']) }} against {{ $naira($calculation['cover']['liabilities']) }} owed
                                    (debts plus partner principal) give a cover of
                                    {{ $calculation['cover']['cover_ratio'] === null ? '—' : number_format((float) $calculation['cover']['cover_ratio'], 2).'×' }};
                                    the minimum is {{ number_format((float) $calculation['cover']['threshold'], 2) }}×. To finalize anyway, say why.
                                </p>
                                <textarea name="cover_ack_reason" rows="3" maxlength="500" required
                                          placeholder="Reason (at least 10 characters)"
                                          class="mt-2 w-full rounded-lg border border-slate-300 px-2 py-1 text-xs text-slate-900">{{ old('cover_ack_reason') }}</textarea>
                            </div>
                        @endif

                        <p>
                            This credits {{ $naira($allocation['distributed']) }} to partner wallets and moves
                            {{ $naira($allocation['remainder']) }} to the company reserve. It uses up these 6 business days.
                            It cannot be undone; corrections are made through wallet adjustments.
                        </p>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
                        <button type="submit" data-loading-text="Finalizing..."
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Finalize pool
                        </button>
                    </div>
                </form>
            </dialog>
        @endif
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-lg font-semibold text-slate-900">Finalized cycles</h2>
        </div>
        @if ($history->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">No cycle has been finalized yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Cycle</th>
                            <th class="px-5 py-3">Period</th>
                            <th class="px-5 py-3">Net profit</th>
                            <th class="px-5 py-3">Pool</th>
                            <th class="px-5 py-3">Partners</th>
                            <th class="px-5 py-3">Remainder</th>
                            <th class="px-5 py-3">Finalized by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($history as $pool)
                            <tr>
                                <td class="px-5 py-3">#{{ $pool->cycle->cycle_number }}</td>
                                <td class="px-5 py-3">{{ $pool->cycle->start_date->format('d M') }} – {{ $pool->cycle->end_date->format('d M Y') }}</td>
                                <td class="px-5 py-3">{{ $naira($pool->total_net_profit) }}</td>
                                <td class="px-5 py-3 font-medium">{{ $naira($pool->pool_amount) }}</td>
                                <td class="px-5 py-3">{{ $pool->shares_count }}</td>
                                <td class="px-5 py-3">{{ $naira($pool->remainder_amount) }}</td>
                                <td class="px-5 py-3">{{ $pool->finalizedBy->name }}<span class="block text-xs text-slate-500">{{ $pool->finalized_at->format('d M Y H:i') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
