@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusClass = [
        'pending' => 'bg-amber-100 text-amber-800',
        'confirmed' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-rose-100 text-rose-800',
    ];
    $tabs = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected', 'all' => 'All'];
@endphp

<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Arbitrage deposits</h1>
        <p class="mt-1 text-sm text-slate-600">
            Check each payment against the bank or cash records before confirming. A confirmed deposit counts as principal
            from the first weekly cycle that starts after today. You cannot confirm a deposit you recorded or that is your own.
        </p>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('arbitrage.deposits.index', ['status' => $key]) }}"
               class="rounded-full px-4 py-1.5 text-sm {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ $label }}@if ($key === 'pending' && $pendingCount > 0) ({{ $pendingCount }})@endif
            </a>
        @endforeach
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($deposits->isEmpty())
            <p class="px-5 py-8 text-sm text-slate-500">No deposits to show.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Partner</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Method</th>
                            <th class="px-4 py-3">Reference</th>
                            <th class="px-4 py-3">Proof</th>
                            <th class="px-4 py-3">Recorded by</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($deposits as $deposit)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $deposit->partner->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $deposit->created_at->format('d M Y H:i') }}</p>
                                </td>
                                <td class="px-4 py-3 font-medium">{{ $naira($deposit->amount) }}</td>
                                <td class="px-4 py-3">{{ str_replace('_', ' ', $deposit->method) }}</td>
                                <td class="px-4 py-3">{{ $deposit->reference ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($deposit->proof_path)
                                        <a class="text-indigo-700 underline" target="_blank" rel="noopener"
                                           href="{{ route('arbitrage.deposits.proof', $deposit) }}">View</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    {{ $deposit->submitter->name }}
                                    @if ($deposit->submitted_by !== $deposit->user_id)
                                        <span class="block text-xs text-slate-500">on the partner's behalf</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium {{ $statusClass[$deposit->status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ ucfirst($deposit->status) }}
                                    </span>
                                    @if ($deposit->reviewer)
                                        <p class="mt-1 text-xs text-slate-500">by {{ $deposit->reviewer->name }}</p>
                                    @endif
                                    @if ($deposit->reject_reason)
                                        <p class="mt-1 text-xs text-slate-500">{{ $deposit->reject_reason }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($deposit->status === 'pending')
                                        @can('confirm', $deposit)
                                            <form method="POST" action="{{ route('arbitrage.deposits.confirm', $deposit) }}"
                                                  data-submit-spinner data-loading-text="Confirming...">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">
                                                    Confirm
                                                </button>
                                            </form>
                                            <details class="mt-2">
                                                <summary class="cursor-pointer text-xs text-rose-700">Reject</summary>
                                                <form method="POST" action="{{ route('arbitrage.deposits.reject', $deposit) }}" class="mt-2 space-y-2"
                                                      data-submit-spinner data-loading-text="Rejecting...">
                                                    @csrf
                                                    <textarea name="reason" rows="2" maxlength="500" required
                                                              placeholder="Reason (at least 10 characters)"
                                                              class="w-56 rounded-lg border border-slate-300 px-2 py-1 text-xs"></textarea>
                                                    <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-700">
                                                        Reject deposit
                                                    </button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="text-xs text-slate-500">Another reviewer must confirm this deposit.</span>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($errors->has('reason'))
                <p class="px-4 pb-4 text-xs text-rose-600">{{ $errors->first('reason') }}</p>
            @endif
            <div class="border-t border-slate-100 px-4 py-3">{{ $deposits->links() }}</div>
        @endif
    </div>
</div>
@endsection
