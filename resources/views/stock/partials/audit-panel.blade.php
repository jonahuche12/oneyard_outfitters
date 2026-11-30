@php
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.') ?: '0';
    $reasonLabel = [
        'interval' => 'Interval reached',
        'half_life' => 'Half of the stock sold',
        'after_failure' => 'Re-audit after a failed count',
    ];
    $due = $audit['due'];
    $last = $audit['recent']->first();
@endphp

<details class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" data-audit-panel>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-5 sm:px-6 [&::-webkit-details-marker]:hidden">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-950">Audit and activity</h2>
                <p class="mt-1 text-sm text-slate-500">Last audit, when the next is due, and movement mix.</p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            @if(! $last)
                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">Never audited</span>
            @elseif($last->passed())
                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Last audit passed</span>
            @else
                <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200">Last audit failed</span>
            @endif
            @if($due)
                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Audit due</span>
            @endif
            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </div>
    </summary>

    <div class="space-y-5 border-t border-slate-100 p-4 sm:p-6">
        <dl class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-100 bg-slate-50/80 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last audit</dt>
                <dd class="mt-2 text-sm font-semibold text-slate-900">
                    {{ $audit['last_date'] ? \Carbon\Carbon::parse($audit['last_date'])->format('j M Y') : 'Never' }}
                    @if($last && $last->isSurplus())<span class="ml-1 text-xs font-semibold text-indigo-700">Surplus</span>@endif
                </dd>
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50/80 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-2 text-sm font-semibold text-slate-900">
                    @if($due)
                        Due now
                    @elseif($audit['due_on'])
                        Next audit {{ \Carbon\Carbon::parse($audit['due_on'])->format('j M Y') }}
                    @else
                        Nothing to count
                    @endif
                </dd>
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50/80 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reason</dt>
                <dd class="mt-2 text-sm text-slate-700">
                    @forelse($audit['reasons'] as $reason){{ $reasonLabel[$reason] ?? $reason }}@if(! $loop->last), @endif @empty — @endforelse
                </dd>
            </div>
        </dl>

        @if($audit['recent']->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3">Date</th>
                            <th class="px-4 py-3 text-right">Counted</th>
                            <th class="px-4 py-3 text-right">Difference</th>
                            <th class="px-4 py-3">Result</th>
                            <th class="px-4 py-3">Audited by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($audit['recent'] as $row)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row->business_date->format('j M Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $qty($row->counted_quantity) }} {{ $item->unit }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $row->isSurplus() ? 'text-indigo-700' : ($row->shortage() !== '0.000' ? 'text-rose-700' : 'text-slate-700') }}">{{ bccomp((string) $row->variance, '0', 3) === 1 ? '+' : '' }}{{ $qty($row->variance) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $row->passed() ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200' }}">{{ $row->passed() ? 'Passed' : 'Failed' }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $row->auditor?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">This item has not been audited yet.</p>
        @endif

        @include('stores.partials.chart', [
            'config' => $audit['chart'],
            'title' => 'Movement mix ('.$item->unit.')',
            'height' => 'h-56',
        ])
    </div>
</details>
