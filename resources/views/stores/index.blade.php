@extends('layouts.app')

@section('content')
@php
    // Semantic tone map (full literal classes so Tailwind can detect them).
    $tones = [
        'indigo'  => ['chip' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',   'strip' => 'bg-gradient-to-r from-indigo-50 via-white to-slate-50'],
        'emerald' => ['chip' => 'bg-emerald-100 text-emerald-700 ring-emerald-200', 'strip' => 'bg-gradient-to-r from-emerald-50 via-white to-slate-50'],
        'amber'   => ['chip' => 'bg-amber-100 text-amber-700 ring-amber-200',      'strip' => 'bg-gradient-to-r from-amber-50 via-white to-slate-50'],
        'sky'     => ['chip' => 'bg-sky-100 text-sky-700 ring-sky-200',            'strip' => 'bg-gradient-to-r from-sky-50 via-white to-slate-50'],
    ];

    // Icon set: 24x24, stroke 1.8, currentColor.
    $paths = [
        'store'    => '<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.75 2.75 0 0 0 5.5 0 2.75 2.75 0 0 0 5 0 2.75 2.75 0 0 0 5.5 0"/><path d="M5 12.5V20h14v-7.5"/><path d="M10 20v-4.5h4V20"/>',
        'warehouse'=> '<path d="M3 21V9l9-5 9 5v12"/><path d="M7 21v-8h10v8M7 17h10"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
        'alert'    => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'inbox'    => '<path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/>',
        'x'        => '<path d="M18 6 6 18M6 6l12 12"/>',
    ];
    $icon = fn (string $name, string $class = 'h-5 w-5') => '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';

    // Standard section header strip.
    $head = fn (string $ic, string $tone, string $title, ?string $desc = null) =>
        '<div class="flex items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6 '.$tones[$tone]['strip'].'">'
        .'<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 '.$tones[$tone]['chip'].'">'.$icon($ic).'</span>'
        .'<div class="min-w-0"><h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">'.e($title).'</h2>'
        .($desc ? '<p class="mt-0.5 text-xs text-slate-500 sm:text-sm">'.e($desc).'</p>' : '')
        .'</div></div>';

    $badge = 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset';
    $activeBadge = $badge.' bg-emerald-50 text-emerald-700 ring-emerald-200';
    $inactiveBadge = $badge.' bg-red-50 text-red-700 ring-red-200';
    $warehouseBadge = $badge.' bg-indigo-50 text-indigo-700 ring-indigo-200';
    $storeBadge = $badge.' bg-slate-100 text-slate-700 ring-slate-200';
    $noCoordBadge = $badge.' bg-amber-50 text-amber-800 ring-amber-200';

    $emptyState = 'flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-10 text-center text-sm text-slate-500';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and search --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            {!! $icon('store', 'h-3.5 w-3.5') !!}
                            Stores
                        </span>
                        <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[10px] font-bold tabular-nums text-cyan-300 sm:text-xs">{{ $stores->total() }} total</span>
                    </div>

                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Stores</h1>
                    <p class="mt-1 max-w-2xl text-xs text-slate-400 sm:text-sm">
                        The general warehouse and every store, with their coordinators and staff.
                    </p>
                </div>

                @can('create', App\Models\Store::class)
                    <a href="{{ route('stores.create') }}" class="oy-btn oy-btn-primary w-full justify-center gap-1.5 sm:w-auto">
                        {!! $icon('plus', 'h-4 w-4') !!}
                        Add Store
                    </a>
                @endcan
            </div>
        </div>

        <form method="GET" action="{{ route('stores.index') }}" class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 p-3 sm:flex-row sm:items-center sm:p-4">
            <div class="relative min-w-0 flex-1">
                <label for="store-search" class="sr-only">Search stores</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">{!! $icon('search', 'h-4 w-4') !!}</span>
                <input
                    id="store-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by name or code"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
            </div>

            <div class="flex gap-2">
                <button type="submit" class="oy-btn oy-btn-primary flex-1 justify-center sm:flex-none">Search</button>

                @if ($search !== '')
                    <a href="{{ route('stores.index') }}" class="oy-btn oy-btn-secondary flex-1 justify-center sm:flex-none">Clear</a>
                @endif
            </div>
        </form>
    </section>

    {{-- Feedback --}}
    @if (session('success'))
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <span class="mt-0.5 shrink-0">{!! $icon('check', 'h-5 w-5') !!}</span>
            <span class="min-w-0 break-words">{{ session('success') }}</span>
        </div>
    @endif

    {{-- List --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {!! $head('store', 'indigo', 'All stores', 'Open a store to see its dashboard, staff and stock.') !!}

        <div class="p-3 sm:p-5">
            @if ($stores->isEmpty())
                <p class="{{ $emptyState }}">
                    <span class="text-slate-400">{!! $icon('inbox', 'h-6 w-6') !!}</span>
                    {{ $search !== '' ? 'No stores match your search.' : 'No stores have been created yet.' }}
                </p>
            @else
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach ($stores as $store)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $store->isWarehouse() ? $tones['indigo']['chip'] : $tones['sky']['chip'] }}">
                                    {!! $icon($store->isWarehouse() ? 'warehouse' : 'store') !!}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <a
                                            href="{{ route('stores.show', $store) }}"
                                            class="min-w-0 break-words text-sm font-bold text-slate-900 hover:text-indigo-700 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-200"
                                        >
                                            {{ $store->name }}
                                        </a>

                                        <span class="shrink-0 {{ $store->is_active ? $activeBadge : $inactiveBadge }}">
                                            {{ $store->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $store->code }}</p>
                                </div>
                            </div>

                            <dl class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-slate-50 p-2.5 text-xs">
                                <div>
                                    <dt class="text-slate-500">Type</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $store->isWarehouse() ? 'General Store' : 'Store' }}</dd>
                                </div>

                                <div>
                                    <dt class="text-slate-500">Staff</dt>
                                    <dd class="mt-0.5 inline-flex items-center gap-1 font-semibold tabular-nums text-slate-900">
                                        <span class="text-slate-400">{!! $icon('users', 'h-3.5 w-3.5') !!}</span>
                                        {{ $store->active_staff_count }}
                                    </dd>
                                </div>

                                <div class="col-span-2 min-w-0">
                                    <dt class="text-slate-500">Coordinator</dt>
                                    @if ($store->coordinatorAssignment)
                                        <dd class="mt-0.5 inline-flex max-w-full items-center gap-1 break-words font-semibold text-slate-900">
                                            <span class="shrink-0 text-slate-400">{!! $icon('user', 'h-3.5 w-3.5') !!}</span>
                                            <span class="min-w-0 break-words">{{ $store->coordinatorAssignment->user->name }}</span>
                                        </dd>
                                    @else
                                        <dd class="mt-1">
                                            <span class="{{ $noCoordBadge }}">
                                                {!! $icon('alert', 'h-3.5 w-3.5') !!}
                                                No coordinator assigned
                                            </span>
                                        </dd>
                                    @endif
                                </div>
                            </dl>

                            <div class="mt-3 border-t border-slate-100 pt-2">
                                <a
                                    href="{{ route('stores.show', $store) }}"
                                    class="inline-flex min-h-10 w-full items-center justify-between rounded-lg px-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50 hover:text-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-200"
                                >
                                    View store
                                    {!! $icon('arrow', 'h-4 w-4') !!}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Store</th>
                                <th scope="col" class="px-4 py-3">Type</th>
                                <th scope="col" class="px-4 py-3">Coordinator</th>
                                <th scope="col" class="px-4 py-3 text-right">Staff</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($stores as $store)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ring-1 {{ $store->isWarehouse() ? $tones['indigo']['chip'] : $tones['sky']['chip'] }}">
                                                {!! $icon($store->isWarehouse() ? 'warehouse' : 'store', 'h-4 w-4') !!}
                                            </span>
                                            <div class="min-w-0">
                                                <a href="{{ route('stores.show', $store) }}" class="font-semibold text-slate-900 hover:text-indigo-700 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                                    {{ $store->name }}
                                                </a>
                                                <div class="text-xs text-slate-500">{{ $store->code }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="{{ $store->isWarehouse() ? $warehouseBadge : $storeBadge }}">
                                            {{ $store->isWarehouse() ? 'General Store' : 'Store' }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3 text-slate-700">
                                        @if ($store->coordinatorAssignment)
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="text-slate-400">{!! $icon('user', 'h-4 w-4') !!}</span>
                                                {{ $store->coordinatorAssignment->user->name }}
                                            </span>
                                        @else
                                            <span class="{{ $noCoordBadge }}">
                                                {!! $icon('alert', 'h-3.5 w-3.5') !!}
                                                No coordinator
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-slate-900">
                                        {{ $store->active_staff_count }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="{{ $store->is_active ? $activeBadge : $inactiveBadge }}">
                                            {{ $store->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('stores.show', $store) }}" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50 hover:text-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                            View {!! $icon('arrow', 'h-4 w-4') !!}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    @if ($stores->hasPages())
        <div>{{ $stores->links() }}</div>
    @endif
</div>
@endsection