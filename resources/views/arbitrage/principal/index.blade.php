@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
@endphp
<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Principal withdrawals</h1>
        <p class="mt-1 text-sm text-slate-600">
            Partners give {{ $noticeDays }} days' notice. Principal keeps earning until it is released. Use the countdown to plan cash.
            Released money goes to the partner's wallet; they withdraw it from there.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-indigo-700">Open requests</p>
            <p class="mt-2 text-2xl font-semibold text-indigo-950">{{ $open->count() }}</p>
        </div>
        <div class="rounded-2xl border border-sky-100 bg-sky-50 p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-sky-700">Total to release</p>
            <p class="mt-2 text-2xl font-semibold text-sky-950">{{ $naira($total) }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-amber-50 p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-amber-700">Due within 7 days</p>
            <p class="mt-2 text-2xl font-semibold text-amber-950">{{ $dueSoon }}</p>
        </div>
    </div>

    @if ($errors->has('withdrawal') || $errors->has('reference'))
        <p class="text-sm text-rose-600">{{ $errors->first('withdrawal') ?: $errors->first('reference') }}</p>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($open->isEmpty())
            <p class="px-5 py-8 text-sm text-slate-500">No principal withdrawals are waiting.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Partner</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Requested</th>
                            <th class="px-4 py-3">Releasable from</th>
                            <th class="px-4 py-3">Countdown</th>
                            <th class="px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($open as $row)
                            @php $days = $row->daysRemaining(); @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $row->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $row->user->email }}</p>
                                </td>
                                <td class="px-4 py-3 font-medium">{{ $naira($row->amount) }}</td>
                                <td class="px-4 py-3">{{ $row->requested_on->format('d M Y') }}</td>
                                <td class="px-4 py-3">{{ $row->matures_on->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($days === 0)
                                        <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800">Ready to release</span>
                                    @elseif ($days <= 7)
                                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800">{{ $days }} days remaining</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $days }} days remaining</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @can('release', $row)
                                        @if ($days === 0)
                                            <details>
                                                <summary class="cursor-pointer text-indigo-700">Release</summary>
                                                <form method="POST" action="{{ route('arbitrage.principal.release', $row) }}" class="mt-2 space-y-2"
                                                      data-submit-spinner data-loading-text="Releasing...">
                                                    @csrf
                                                    <input name="reference" type="text" maxlength="100" placeholder="Reference (optional)"
                                                           class="w-56 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">
                                                        Release {{ $naira($row->amount) }}
                                                    </button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="text-xs text-slate-500">Not yet releasable</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-500">View only</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="text-lg font-semibold text-slate-900">Recent history</h2></div>
        @if ($history->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">Nothing released or cancelled yet.</p>
        @else
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($history as $row)
                    <li class="px-5 py-3">
                        {{ $row->user->name }}: {{ $naira($row->amount) }},
                        {{ $row->status === 'released' ? 'released '.optional($row->released_at)->format('d M Y').($row->releaser ? ' by '.$row->releaser->name : '') : 'cancelled '.optional($row->cancelled_at)->format('d M Y') }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
