@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z"/></svg>
                Oneyard Outfitters
            </span>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Dashboard</h1>
            <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                Welcome back, {{ auth()->user()->name }}.
            </p>
        </div>
    </section>

    @php
        // Presentation lookup only: the store this user is currently assigned to, if any.
        $myStoreAssignment = auth()->user()->activeStoreAssignment;
    @endphp

    {{-- Modules --}}
    <section aria-label="Modules" class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">

        {{-- Stores --}}
        @can('viewAny', App\Models\Store::class)
            <a href="{{ route('stores.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-cyan-100 bg-cyan-50/60 p-4 transition hover:border-cyan-300 hover:bg-cyan-50 focus:outline-none focus:ring-2 focus:ring-cyan-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-cyan-100 text-cyan-700 ring-1 ring-cyan-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 9.5 5 4h14l2 5.5"/><path d="M3 9.5a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12.5V20h14v-7.5M10 20v-4.5h4V20"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-cyan-800 ring-1 ring-inset ring-cyan-200 sm:inline-flex">Manage<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Stores</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">All stores, stock, sales and daily operations</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-cyan-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endcan

        {{-- Stock audits --}}
        @can('viewOverview', App\Models\StockAudit::class)
            <a href="{{ route('stock-audits.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-orange-100 bg-orange-50/60 p-4 transition hover:border-orange-300 hover:bg-orange-50 focus:outline-none focus:ring-2 focus:ring-orange-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-700 ring-1 ring-orange-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-orange-800 ring-1 ring-inset ring-orange-200 sm:inline-flex">Audit<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Stock audits</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Count stock in any store and see which audits are due</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-orange-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endcan

        {{-- My store --}}
        @if ($myStoreAssignment)
            <a href="{{ route('stores.show', $myStoreAssignment->store_id) }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-teal-100 bg-teal-50/60 p-4 transition hover:border-teal-300 hover:bg-teal-50 focus:outline-none focus:ring-2 focus:ring-teal-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-100 text-teal-700 ring-1 ring-teal-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-teal-800 ring-1 ring-inset ring-teal-200 sm:inline-flex">Open<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">My store</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Daily cash, stock and sales for your assigned store</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-teal-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endif

        {{-- Staff --}}
        @can('viewAny', App\Models\User::class)
            <a href="{{ route('staff.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/60 p-4 transition hover:border-indigo-300 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-indigo-800 ring-1 ring-inset ring-indigo-200 sm:inline-flex">Manage<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Staff</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Staff accounts and access management</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-indigo-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endcan

        {{-- Organizations --}}
        @can('viewAny', App\Models\Organization::class)
            <a href="{{ route('organizations.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/60 p-4 transition hover:border-sky-300 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-sky-800 ring-1 ring-inset ring-sky-200 sm:inline-flex">Manage<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Organizations</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Organization records, contacts and requirements</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-sky-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endcan

        {{-- Leads --}}
        @can('viewAny', App\Models\Lead::class)
            <a href="{{ route('leads.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/60 p-4 transition hover:border-violet-300 hover:bg-violet-50 focus:outline-none focus:ring-2 focus:ring-violet-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-violet-800 ring-1 ring-inset ring-violet-200 sm:inline-flex">Manage<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Leads</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Enquiries and prospects to convert into organizations</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-violet-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endcan

        {{-- Quotations --}}
        @if (auth()->user()->hasPermission('quotations.view'))
            <a href="{{ route('quotations.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/60 p-4 transition hover:border-amber-300 hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200 sm:inline-flex">View<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Quotations</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Commercial pipeline</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-amber-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endif

        {{-- Orders --}}
        @can('viewAny', App\Models\Order::class)
            <a href="{{ route('orders.index') }}" class="group flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/60 p-4 transition hover:border-emerald-300 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-400 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12l2 2 4-4M9 17h6"/></svg>
                    </span>
                    <span class="hidden items-center gap-1 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200 sm:inline-flex">View<svg class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-slate-900">Orders</div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">Order fulfillment and production</div>
                </div>
                <svg class="mt-1 h-5 w-5 shrink-0 text-emerald-400 sm:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        @endcan

        {{-- Payments --}}
        @if (auth()->user()->hasPermission('payments.view'))
            <div aria-disabled="true" class="flex min-w-0 cursor-not-allowed items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 opacity-80 sm:flex-col sm:gap-4 sm:p-5">
                <div class="flex w-auto items-start justify-between gap-4 sm:w-full">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-200 text-slate-600 ring-1 ring-slate-300">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 14.5h.01"/></svg>
                    </span>
                    <span class="hidden rounded-full bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 sm:inline-flex">Coming soon</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-base font-bold text-slate-700">Payments</span>
                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600 sm:hidden">Coming soon</span>
                    </div>
                    <div class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">Financial activity</div>
                </div>
            </div>
        @endif

    </section>

    @include('dashboard.partials.arbitrage-partner')

    {{-- About --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-start gap-3 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6 sm:py-5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-slate-900">Oneyard Outfitters</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    Institutional supply and uniform management system.
                    Use the navigation to manage organizations, staff and the operational pipeline.
                </p>
            </div>
        </div>
    </section>

</div>
@endsection