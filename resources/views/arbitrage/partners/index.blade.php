@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusClass = [
        'active' => 'bg-emerald-100 text-emerald-800',
        'suspended' => 'bg-amber-100 text-amber-800',
        'closed' => 'bg-slate-100 text-slate-700',
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Arbitrage partners</h1>
        <p class="mt-1 text-sm text-slate-600">
            Partners are enrolled by giving a staff account the Arbitrage Partner role. A deposit recorded here on a partner's
            behalf still has to be confirmed by someone else in finance. Terms version in force: {{ $termsVersion }}.
        </p>
    </div>

    <div class="rounded-2xl border border-amber-100 bg-amber-50 px-5 py-4 text-sm text-amber-900">
        Principal waiting to be released: <span class="font-semibold">{{ $naira($dueTotal) }}</span>
        ({{ $dueCount }} {{ $dueCount === 1 ? 'request' : 'requests' }}).
        @can('viewAny', \App\Models\ArbitragePrincipalWithdrawal::class)
            <a class="ml-1 font-medium text-indigo-700 underline" href="{{ route('arbitrage.principal.index') }}">See the countdown</a>
        @endcan
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($partners->isEmpty())
            <p class="px-5 py-8 text-sm text-slate-500">No partners yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Partner</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Terms</th>
                            <th class="px-5 py-3">Principal</th>
                            <th class="px-5 py-3">Deposits waiting</th>
                            <th class="px-5 py-3">Principal withdrawal</th>
                            <th class="px-5 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($partners as $partner)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $partner->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $partner->user->email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium {{ $statusClass[$partner->status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ ucfirst($partner->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($partner->terms_accepted_at && $partner->terms_version === $termsVersion)
                                        Accepted {{ $partner->terms_accepted_at->format('d M Y') }}
                                    @else
                                        <span class="text-amber-700">Not accepted</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 font-medium">{{ $naira($principal[$partner->user_id] ?? '0.00') }}</td>
                                <td class="px-5 py-3">{{ $pending[$partner->user_id] ?? 0 }}</td>
                                <td class="px-5 py-3">
                                    @php $pw = $withdrawals[$partner->user_id] ?? null; @endphp
                                    @if ($pw)
                                        @php $d = $pw->daysRemaining(); @endphp
                                        <p class="font-medium">{{ $naira($pw->amount) }}</p>
                                        @if ($d === 0)
                                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Ready to release</span>
                                        @else
                                            <span class="rounded-full px-2 py-1 text-xs font-medium {{ $d <= 7 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">{{ $d }} days remaining</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @can('submitFor', [\App\Models\ArbitrageDeposit::class, $partner->user])
                                        <details>
                                            <summary class="cursor-pointer text-indigo-700">Record a deposit</summary>
                                            <form method="POST" action="{{ route('arbitrage.partners.deposits.store', $partner) }}"
                                                  enctype="multipart/form-data" class="mt-3 w-64 space-y-2"
                                                  data-submit-spinner>
                                                @csrf
                                                <input name="amount" type="text" inputmode="decimal" required placeholder="Amount (min {{ number_format($depositMinimum) }})"
                                                       class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <select name="method" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                    <option value="bank_transfer">Bank transfer</option>
                                                    <option value="cash">Cash</option>
                                                </select>
                                                <input name="reference" type="text" maxlength="100" placeholder="Reference (bank transfers)"
                                                       class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <input name="proof" type="file" accept="image/*,application/pdf" class="block w-full text-xs">
                                                <button type="submit" data-loading-text="Saving..."
                                                        class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700">
                                                    Record deposit
                                                </button>
                                            </form>
                                        </details>
                                    @else
                                        —
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $partners->links() }}</div>
        @endif
    </div>
</div>
@endsection
