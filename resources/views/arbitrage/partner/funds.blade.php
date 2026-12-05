@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
    $trail = $funds['trailing'];
@endphp

<div class="rounded-2xl border border-slate-200 bg-white shadow-sm" id="where-the-funds-are">
    <div class="border-b border-slate-100 px-5 py-4">
        <h2 class="text-lg font-semibold text-slate-900">Where the funds are</h2>
        <p class="text-sm text-slate-500">
            Partner money is pooled with the company's capital and used to buy and sell stock. It is not held in a separate account for you.
            Below is what your own principal has earned in each cycle.
        </p>
    </div>

    <div class="px-5 py-4">
        <h3 class="text-sm font-semibold text-slate-900">What each cycle paid</h3>
    </div>
    @if ($funds['history'] === [])
        <p class="px-5 pb-4 text-sm text-slate-500">No cycle has been finalized yet.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Cycle</th>
                        <th class="px-5 py-3">Your principal counted</th>
                        <th class="px-5 py-3">You were credited</th>
                        <th class="px-5 py-3">Annualised</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($funds['history'] as $row)
                        <tr>
                            <td class="px-5 py-3">#{{ $row['cycle_number'] }}<span class="block text-xs text-slate-500">{{ \Carbon\Carbon::parse($row['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($row['to'])->format('d M Y') }}</span></td>
                            <td class="px-5 py-3">{{ $money($row['principal']) }}</td>
                            <td class="px-5 py-3 font-medium">{{ $money($row['credited']) }}</td>
                            <td class="px-5 py-3">{{ $row['annualised'] === null ? '—' : $row['annualised'].'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
        @if ($trail['annualised'] === null)
            No weekly credits yet, so there is no yearly figure to show.
        @else
            Over the last {{ $trail['cycles'] }} cycle(s) ({{ $trail['days'] }} days) you were credited {{ $money($trail['credited']) }},
            about {{ $trail['annualised'] }}% a year on your principal so far.
        @endif
        <p class="mt-2 text-xs text-slate-500">
            This is what happened, not a forecast. Returns vary with company profit, can be nothing in a loss week, and are not guaranteed. Only your principal is guaranteed.
        </p>
    </div>
</div>
