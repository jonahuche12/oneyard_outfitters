@extends('layouts.app')

@section('content')
@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
    $cards = [
        ['Spent (delivered)', $spent, 'text-emerald-700'],
        ['Committed (claimed or being delivered)', $committed, 'text-indigo-700'],
        ['Pending (not yet claimed)', $pending, 'text-slate-700'],
        ['Failed', $failed, 'text-red-700'],
        ['Cancelled or expired', $closed, 'text-slate-700'],
        ['Created in range', $createdAll, 'text-slate-900'],
    ];
@endphp
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Rewards cost report</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">Spent counts delivered rewards by delivery day. Other figures count rewards by the day they were created. Days are Lagos days.</p>
            <a href="{{ route('rewards.manage.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-white/10 px-3 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">Back to rewards</a>
        </div>
    </section>

    <form method="GET" action="{{ route('rewards.manage.report') }}" class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-end sm:p-4">
        <label class="text-xs font-semibold text-slate-600">From
            <input type="date" name="from" value="{{ $from }}" class="mt-1 block min-h-10 rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-xs font-semibold text-slate-600">To
            <input type="date" name="to" value="{{ $to }}" class="mt-1 block min-h-10 rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </label>
        <select name="store_id" class="min-h-10 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <option value="">All stores</option>
            @foreach ($stores as $store)
                <option value="{{ $store->id }}" @selected($storeId === $store->id)>{{ $store->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="min-h-10 rounded-xl bg-slate-900 px-5 text-sm font-bold text-white hover:bg-slate-800">Apply</button>
    </form>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($cards as [$label, $c, $tone])
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" data-report-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold {{ $tone }}">{{ $money($c['total']) }}</p>
                <p class="text-xs text-slate-500">{{ number_format($c['n']) }} {{ $c['n'] === 1 ? 'reward' : 'rewards' }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">By store</h2>
            @if ($byStore->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No rewards in this range.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2 pr-3">Store</th><th class="py-2 pr-3">Created</th><th class="py-2">Spent</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($byStore as $row)
                            <tr>
                                <td class="py-2 pr-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                                <td class="py-2 pr-3">{{ $row['created_n'] }} · {{ $money($row['created_total']) }}</td>
                                <td class="py-2">{{ $row['spent_n'] }} · {{ $money($row['spent_total']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">Delivered by network</h2>
            @if ($byNetwork->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Nothing delivered in this range.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2 pr-3">Network</th><th class="py-2 pr-3">Rewards</th><th class="py-2">Spent</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($byNetwork as $row)
                            <tr>
                                <td class="py-2 pr-3 font-medium text-slate-900">{{ $row->network ? strtoupper($row->network) : 'Unknown' }}</td>
                                <td class="py-2 pr-3">{{ $row->n }}</td>
                                <td class="py-2">{{ $money($row->total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
