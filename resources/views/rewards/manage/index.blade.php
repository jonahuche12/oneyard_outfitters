@extends('layouts.app')

@section('content')
@php
    $tabs = ['attention' => 'Needs attention', 'progress' => 'In progress', 'delivered' => 'Delivered', 'closed' => 'Cancelled / expired', 'all' => 'All'];
    $tone = [
        'pending' => 'bg-slate-100 text-slate-700 ring-slate-200', 'sent' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'claimed' => 'bg-indigo-50 text-indigo-700 ring-indigo-200', 'delivering' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'failed' => 'bg-red-50 text-red-700 ring-red-200',
        'unknown' => 'bg-amber-50 text-amber-700 ring-amber-200', 'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'expired' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
    $mask = fn ($p) => substr((string) $p, 0, 4).'****'.substr((string) $p, -3);
    $tz = config('stores.timezone', 'Africa/Lagos');
@endphp
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Customer rewards</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">Airtime rewards earned from store sales. Phone numbers are masked.</p>
            @can('viewTiers', \App\Models\CustomerReward::class)
                <a href="{{ route('rewards.tiers.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-white/10 px-3 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">Reward tiers</a>
            @endcan
            <a href="{{ route('rewards.manage.report') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-white/10 px-3 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20">Cost report</a>
        </div>
        <nav class="flex gap-1.5 overflow-x-auto border-t border-slate-100 bg-slate-50 px-3 py-2.5 sm:px-4" aria-label="Reward tabs">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('rewards.manage.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                   class="inline-flex min-h-10 shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold transition {{ $tab === $key ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    <form method="GET" action="{{ route('rewards.manage.index') }}" class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:p-4">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Sale number, or last 4 digits of the phone"
               class="block min-h-10 min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        <select name="store_id" class="min-h-10 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <option value="">All stores</option>
            @foreach ($stores as $store)
                <option value="{{ $store->id }}" @selected($storeId === $store->id)>{{ $store->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="min-h-10 rounded-xl bg-slate-900 px-5 text-sm font-bold text-white hover:bg-slate-800">Filter</button>
        @if ($search !== '' || $storeId)
            <a href="{{ route('rewards.manage.index', ['tab' => $tab]) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700">Clear</a>
        @endif
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($rewards->isEmpty())
            <p class="px-4 py-10 text-center text-sm text-slate-500" data-rewards-empty>No rewards in this view.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Sale</th><th class="px-4 py-3">Store</th><th class="px-4 py-3">Phone</th>
                            <th class="px-4 py-3">Reward</th><th class="px-4 py-3">Network</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rewards as $reward)
                            <tr data-reward-row>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold"><a href="{{ route('rewards.manage.show', $reward) }}" class="text-indigo-700 hover:underline">{{ $reward->sale?->sale_number ?? '—' }}</a></td>
                                <td class="px-4 py-3 text-slate-700">{{ $reward->store?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ $mask($reward->phone) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">₦{{ number_format((float) $reward->reward_amount, 0) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $reward->network ? strtoupper($reward->network) : '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $tone[$reward->status] ?? $tone['pending'] }}">{{ ucfirst($reward->status) }}</span>
                                    @if ($reward->needs_review_at)<span class="ml-1 text-[11px] font-semibold text-amber-700">review</span>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $reward->created_at?->timezone($tz)->format('j M Y, g:i a') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-4">{{ $rewards->links() }}</div>
        @endif
    </section>
</div>
@endsection
