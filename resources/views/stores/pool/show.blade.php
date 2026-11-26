@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $date = fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y');
    $pct = fn ($v, $dp = 1) => number_format((float) $v * 100, $dp).'%';
    $holdLabels = [
        'stock_variance' => 'Stock has unexplained differences. Resolve them in stock accountability.',
        'remittance_overdue' => 'A remittance is overdue. The store must remit its closing balance.',
        'unclosed_days_in_cycle' => 'A day inside this cycle was never closed.',
        'no_eligible_staff' => 'No staff were assigned to this store during the cycle.',
        'inactive_staff' => 'A staff member earning a share is no longer active.',
    ];
    $c = $calculation;
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <a href="{{ route('stores.show', $store) }}" class="text-xs font-semibold text-emerald-300 hover:text-emerald-200">&larr; {{ $store->name }}</a>
                    <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store finance pool</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                        Cycle {{ $cycle['cycle_number'] }}
                        @if($cycle['ready'])
                            &middot; {{ $date($cycle['from']) }} to {{ $date($cycle['to']) }}
                        @endif
                    </p>
                </div>

                @if($canFinalize && $cycle['ready'] && $holds === [])
                    <button type="button" data-open-pool-finalize class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                        Finalize pool
                    </button>
                @endif
            </div>
        </div>
    </section>

    @if(! $cycle['ready'])
        <section class="oy-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Cycle {{ $cycle['cycle_number'] }} is not complete yet</h2>
            <p class="mt-1 text-sm text-slate-600">
                {{ count($cycle['days']) }} of {{ $cycle['size'] }} closed days so far. The pool can be calculated once {{ $cycle['size'] }} days have been closed.
            </p>
            @if($cycle['unclosed_in_span'] !== [])
                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">
                    These past days were never closed and will block the cycle:
                    {{ collect($cycle['unclosed_in_span'])->map($date)->implode(', ') }}.
                </div>
            @endif
        </section>
    @else
        @if($holds !== [])
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5" role="alert">
                <h2 class="text-sm font-bold text-amber-900">This pool cannot be finalized yet</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-900">
                    @foreach($holds as $reason)
                        <li>{{ $holdLabels[$reason] ?? ucfirst(str_replace('_', ' ', $reason)) }}</li>
                    @endforeach
                </ul>
                @if($c['unclosed_in_span'] !== [])
                    <p class="mt-2 text-xs text-amber-800">Unclosed days: {{ collect($c['unclosed_in_span'])->map($date)->implode(', ') }}.</p>
                @endif
            </section>
        @endif

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach([
                ['Net profit', $naira($c['net_profit']), 'Collected margin '.$naira($c['collected_margin']).' minus operating expenses '.$naira($c['operating_expenses'])],
                ['Pool', $naira($c['pool_amount']), $naira($c['capped_amount']).' (5% of net profit, capped) × '.$pct($c['performance_factor'])],
                ['Reserve', $naira($c['reserve_amount']), 'Held for the store'],
                ['Staff portion', $naira($c['staff_amount']), 'Shared by points'],
            ] as [$label, $value, $note])
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    <p class="mt-1 break-words text-lg font-bold tabular-nums text-slate-900">{{ $value }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $note }}</p>
                </div>
            @endforeach
        </section>

        <section class="oy-card overflow-hidden">
            <div class="border-b border-slate-100 px-4 py-3 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Performance factor: {{ $pct($c['performance_factor']) }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-2">Measure</th><th class="px-4 py-2">Result</th><th class="px-4 py-2 text-right">Weight</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="px-4 py-2">Active sales days</td><td class="px-4 py-2">{{ $c['components']['active_sales_days'] }} of {{ $c['components']['cycle_days'] }}</td><td class="px-4 py-2 text-right">40%</td></tr>
                        <tr><td class="px-4 py-2">Collection ({{ $naira($c['collections']) }} of {{ $naira($c['revenue']) }})</td><td class="px-4 py-2">{{ $pct($c['collection_ratio']) }}</td><td class="px-4 py-2 text-right">30%</td></tr>
                        <tr><td class="px-4 py-2">Remittances on time</td><td class="px-4 py-2">{{ $c['components']['on_time_remittance_days'] }} of {{ $c['components']['cycle_days'] }} days</td><td class="px-4 py-2 text-right">20%</td></tr>
                        <tr><td class="px-4 py-2">Stock balanced</td><td class="px-4 py-2">{{ $c['components']['stock_balanced'] ? 'Yes' : $c['components']['stock_unexplained_items'].' item(s) unexplained' }}</td><td class="px-4 py-2 text-right">10%</td></tr>
                    </tbody>
                </table>
            </div>
            @if($c['uncosted_lines'])
                <p class="border-t border-slate-100 px-4 py-3 text-xs text-amber-800 sm:px-6">{{ $c['uncosted_lines'] }} sale line(s) have no cost and are excluded from the margin.</p>
            @endif
        </section>

        <section class="oy-card overflow-hidden">
            <div class="border-b border-slate-100 px-4 py-3 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Staff allocation preview</h2>
                <p class="mt-0.5 text-xs text-slate-500">Nothing is credited until the pool is finalized.</p>
            </div>
            @if($allocation['shares'] === [])
                <p class="px-4 py-5 text-sm text-slate-600 sm:px-6">No staff shares for this cycle.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-2">Staff</th><th class="px-4 py-2">Role</th><th class="px-4 py-2 text-right">Points</th><th class="px-4 py-2 text-right">Amount</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allocation['shares'] as $share)
                                <tr>
                                    <td class="px-4 py-2">
                                        {{ $names[$share['user_id']] ?? 'User #'.$share['user_id'] }}
                                        @unless($share['is_active'])
                                            <span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">Inactive</span>
                                        @endunless
                                    </td>
                                    <td class="px-4 py-2">{{ ucfirst($share['role']) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ $share['points'] }}</td>
                                    <td class="px-4 py-2 text-right font-semibold tabular-nums">{{ $naira($share['amount']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(bccomp($allocation['unallocated_to_reserve'], '0', 2) > 0)
                    <p class="border-t border-slate-100 px-4 py-3 text-xs text-slate-600 sm:px-6">
                        {{ $naira($allocation['unallocated_to_reserve']) }} exceeds the coordinator ceiling and goes to the reserve.
                    </p>
                @endif
            @endif
        </section>
    @endif

    <section class="oy-card overflow-hidden">
        <div class="border-b border-slate-100 px-4 py-3 sm:px-6">
            <h2 class="text-base font-bold text-slate-900">Finalized pools</h2>
        </div>
        @if($history->isEmpty())
            <p class="px-4 py-5 text-sm text-slate-600 sm:px-6">No pool has been finalized for this store yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-2">Cycle</th><th class="px-4 py-2">Period</th><th class="px-4 py-2 text-right">Pool</th><th class="px-4 py-2 text-right">Reserve</th><th class="px-4 py-2">Finalized</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($history as $pool)
                            <tr>
                                <td class="px-4 py-2">#{{ $pool->cycle?->cycle_number }}</td>
                                <td class="px-4 py-2">@if($pool->cycle){{ $date($pool->cycle->start_date) }} to {{ $date($pool->cycle->end_date) }}@endif</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $naira($pool->pool_amount) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $naira($pool->reserve_amount) }}</td>
                                <td class="px-4 py-2">{{ $pool->finalized_at?->format('d M Y') }}@if($pool->finalizedBy) by {{ $pool->finalizedBy->name }}@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @php
        $reserveLabels = [
            'pool_reserve' => 'Pool reserve',
            'pool_excess' => 'Coordinator ceiling excess',
            'credit' => 'Credit',
            'spend' => 'Spend',
            'reversal' => 'Reversal',
        ];
        $spendReopen = old('form') === 'spend' && $errors->any();
    @endphp

    <section class="oy-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-base font-bold text-slate-900">Reserve</h2>
                <p class="text-xs text-slate-500">Balance is the sum of all entries below.</p>
            </div>
            <div class="flex items-center gap-4">
                <p class="text-xl font-bold tabular-nums text-slate-900">{{ $naira($reserveBalance) }}</p>
                @if($canSpend)
                    <button type="button" data-open-dialog="store-pool-spend-dialog" class="oy-btn oy-btn-primary">Record spend</button>
                @endif
            </div>
        </div>
        @if($reserveEntries->isEmpty())
            <p class="px-4 py-5 text-sm text-slate-600 sm:px-6">No reserve entries yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-2">Date</th><th class="px-4 py-2">Type</th><th class="px-4 py-2 text-right">Amount</th><th class="px-4 py-2">Reason</th><th class="px-4 py-2">By</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($reserveEntries as $entry)
                            <tr>
                                <td class="px-4 py-2">{{ $entry->created_at?->format('d M Y H:i') }}</td>
                                <td class="px-4 py-2">{{ $reserveLabels[$entry->type] ?? $entry->type }}@if($entry->reverses_entry_id) <span class="text-xs text-slate-500">(of #{{ $entry->reverses_entry_id }})</span>@endif</td>
                                <td class="px-4 py-2 text-right tabular-nums {{ (float) $entry->amount < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $entry->amount < 0 ? '-' : '+' }}{{ $naira(abs((float) $entry->amount)) }}</td>
                                <td class="px-4 py-2">{{ $entry->reason }}</td>
                                <td class="px-4 py-2">{{ $entry->creator?->name }}</td>
                                <td class="px-4 py-2 text-right">
                                    @if($canReverse && $entry->type === 'spend')
                                        @if(in_array($entry->id, $reversedIds, true))
                                            <span class="text-xs text-slate-500">Reversed</span>
                                        @else
                                            <button type="button"
                                                    data-open-reverse
                                                    data-action="{{ route('stores.pool.reserve.reverse', [$store, $entry]) }}"
                                                    data-amount="{{ $naira(abs((float) $entry->amount)) }}"
                                                    class="text-xs font-semibold text-red-700 hover:text-red-900">Reverse</button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($canSpend)
        <dialog id="store-pool-spend-dialog"
                @if($spendReopen) data-reopen @endif
                aria-labelledby="store-pool-spend-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('stores.pool.reserve.spend', $store) }}" data-submit-spinner>
                @csrf
                <input type="hidden" name="form" value="spend">
                <div class="space-y-3 p-5">
                    <h2 id="store-pool-spend-title" class="text-base font-bold">Record reserve spend</h2>
                    <p class="text-sm text-slate-600">Available: {{ $naira($reserveBalance) }}. A spend cannot be edited; mistakes are corrected by reversing it.</p>
                    <label class="block text-sm font-medium text-slate-700">Amount (NGN)
                        <input type="text" name="amount" inputmode="decimal" required value="{{ $spendReopen ? old('amount') : '' }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </label>
                    <label class="block text-sm font-medium text-slate-700">Reason (10 to 500 characters)
                        <textarea name="reason" rows="3" required maxlength="500"
                                  class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $spendReopen ? old('reason') : '' }}</textarea>
                    </label>
                    @if($spendReopen)
                        <p class="text-sm text-red-700">{{ $errors->first('amount') ?: ($errors->first('reason') ?: $errors->first()) }}</p>
                    @endif
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Recording..." class="oy-btn oy-btn-primary w-full sm:w-auto">Record spend</button>
                </div>
            </form>
        </dialog>
    @endif

    @if($canReverse)
        <dialog id="store-pool-reverse-dialog"
                aria-labelledby="store-pool-reverse-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="#" data-reverse-form data-submit-spinner>
                @csrf
                <div class="space-y-3 p-5">
                    <h2 id="store-pool-reverse-title" class="text-base font-bold">Reverse this spend?</h2>
                    <p class="text-sm text-slate-600">This returns <span data-reverse-amount class="font-semibold"></span> to the reserve. It can only be done once.</p>
                    <label class="block text-sm font-medium text-slate-700">Reason (10 to 500 characters)
                        <textarea name="reason" rows="3" required maxlength="500"
                                  class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </label>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Reversing..." class="oy-btn oy-btn-primary w-full sm:w-auto">Reverse spend</button>
                </div>
            </form>
        </dialog>
    @endif

    @if($canFinalize && $cycle['ready'] && $holds === [])
        <dialog id="store-pool-finalize-dialog"
                aria-labelledby="store-pool-finalize-title"
                class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('stores.pool.finalize', $store) }}" data-submit-spinner>
                @csrf
                <div class="space-y-3 p-5">
                    <h2 id="store-pool-finalize-title" class="text-base font-bold">Finalize cycle {{ $cycle['cycle_number'] }}?</h2>
                    <p class="text-sm text-slate-600">
                        This credits {{ $naira($c['staff_amount']) }} to staff wallets and records {{ $naira($c['reserve_amount']) }} in the store reserve.
                        It cannot be undone; corrections are made through wallet adjustments.
                    </p>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-pool-finalize class="oy-btn oy-btn-secondary w-full sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Finalizing..." class="oy-btn oy-btn-primary w-full sm:w-auto">Finalize pool</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
@endsection
