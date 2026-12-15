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
    // [tile classes, icon chip classes, icon paths]
    $cardStyle = [
        ['border-emerald-100 bg-emerald-50/60', 'bg-emerald-100 text-emerald-700', '<path d="m5 12 4 4L19 6"/>'],
        ['border-indigo-100 bg-indigo-50/60', 'bg-indigo-100 text-indigo-700', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        ['border-slate-200 bg-slate-50/70', 'bg-slate-200 text-slate-700', '<path d="M6 3h12M6 21h12M7 3c0 5 5 6 5 9s-5 4-5 9M17 3c0 5-5 6-5 9s5 4 5 9"/>'],
        ['border-rose-100 bg-rose-50/60', 'bg-rose-100 text-rose-700', '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/>'],
        ['border-slate-200 bg-slate-50/70', 'bg-slate-200 text-slate-700', '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>'],
        ['border-blue-100 bg-blue-50/60', 'bg-blue-100 text-blue-700', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    ];
@endphp
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('rewards.manage.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to rewards
            </a>
            <div class="mt-3 flex items-start gap-3 sm:mt-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-cyan-300 ring-1 ring-white/15">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                </span>
                <div class="min-w-0">
                    <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Rewards cost report</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">Spent counts delivered rewards by delivery day. Other figures count rewards by the day they were created. Days are Lagos days.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Filters --}}
    <form method="GET" action="{{ route('rewards.manage.report') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:grid-cols-2 sm:p-4 lg:flex lg:items-end">
        <label class="text-xs font-semibold text-slate-600 lg:w-44">From
            <input type="date" name="from" value="{{ $from }}" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </label>
        <label class="text-xs font-semibold text-slate-600 lg:w-44">To
            <input type="date" name="to" value="{{ $to }}" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </label>
        <select name="store_id" class="min-h-10 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100 lg:w-56">
            <option value="">All stores</option>
            @foreach ($stores as $store)
                <option value="{{ $store->id }}" @selected($storeId === $store->id)>{{ $store->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-indigo-700 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-300">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/></svg>
            Apply
        </button>
    </form>

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($cards as $i => [$label, $c, $tone])
            @php [$box, $chip, $icon] = $cardStyle[$i]; @endphp
            <div class="flex items-start gap-3 rounded-2xl border p-4 shadow-sm {{ $box }}" data-report-card>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $chip }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">{!! $icon !!}</svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    <p class="mt-1 break-words text-2xl font-bold tabular-nums {{ $tone }}">{{ $money($c['total']) }}</p>
                    <p class="text-xs text-slate-500">{{ number_format($c['n']) }} {{ $c['n'] === 1 ? 'reward' : 'rewards' }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

        {{-- By store --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-4 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                    </span>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">By store</h2>
                </div>
            </div>

            @if ($byStore->isEmpty())
                <div class="m-3 rounded-xl border border-dashed border-indigo-200 bg-indigo-50/40 px-4 py-8 text-center sm:m-4">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-indigo-100 text-indigo-600"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No rewards in this range.</p>
                </div>
            @else
                {{-- Mobile cards --}}
                <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                    @foreach ($byStore as $row)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <h3 class="break-words text-sm font-bold text-slate-900">{{ $row['name'] }}</h3>
                            <div class="mt-3 grid grid-cols-2 gap-2.5">
                                <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-indigo-700">Created</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-indigo-900">{{ $money($row['created_total']) }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $row['created_n'] }} {{ \Illuminate\Support\Str::plural('reward', (int) $row['created_n']) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-emerald-700">Spent</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-emerald-900">{{ $money($row['spent_total']) }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $row['spent_n'] }} {{ \Illuminate\Support\Str::plural('reward', (int) $row['spent_n']) }}</p>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                            <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Store</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-indigo-700">Created</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-emerald-700">Spent</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($byStore as $row)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-indigo-900">{{ $row['created_n'] }} · {{ $money($row['created_total']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums text-emerald-800">{{ $row['spent_n'] }} · {{ $money($row['spent_total']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Delivered by network --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-sky-50 px-4 py-4 sm:px-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg>
                    </span>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Delivered by network</h2>
                </div>
            </div>

            @if ($byNetwork->isEmpty())
                <div class="m-3 rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-8 text-center sm:m-4">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">Nothing delivered in this range.</p>
                </div>
            @else
                {{-- Mobile cards --}}
                <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                    @foreach ($byNetwork as $row)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="text-sm font-bold text-slate-900">{{ $row->network ? strtoupper($row->network) : 'Unknown' }}</h3>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $row->n }} {{ \Illuminate\Support\Str::plural('reward', (int) $row->n) }}</span>
                            </div>
                            <div class="mt-3 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                <p class="text-xs font-semibold text-emerald-700">Spent</p>
                                <p class="mt-1 text-sm font-bold tabular-nums text-emerald-900">{{ $money($row->total) }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-emerald-50">
                            <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Network</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Rewards</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-emerald-700">Spent</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($byNetwork as $row)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $row->network ? strtoupper($row->network) : 'Unknown' }}</td>
                                <td class="px-4 py-3 tabular-nums text-slate-700">{{ $row->n }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums text-emerald-800">{{ $money($row->total) }}</td>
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