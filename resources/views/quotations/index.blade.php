@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page header and primary action --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                            Commercial offers
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Quotations</h1>

                        <span id="quotations-total-badge" data-list-total-badge class="inline-flex min-w-[2rem] items-center justify-center rounded-full bg-cyan-400/15 px-2.5 py-1 text-xs font-bold tabular-nums text-cyan-300 ring-1 ring-inset ring-cyan-300/30">
                            {{ $quotations->total() }}
                        </span>
                    </div>

                    <p class="mt-2 max-w-2xl text-xs text-slate-300 sm:text-sm">
                        Manage commercial offers issued to organizations. Quotations are created from an organization's account.
                    </p>
                </div>

                @can('viewAny', App\Models\Organization::class)
                    <div class="w-full sm:w-auto">
                        <a href="{{ route('organizations.index') }}" class="group flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-center text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:w-auto">
                            <svg class="h-5 w-5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                            <span>Open Organizations</span>
                        </a>
                    </div>
                @endcan
            </div>
        </div>
    </section>

    {{-- Feedback --}}
    @if (session('success'))
        <div class="flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
            <span class="min-w-0 break-words">{{ session('success') }}</span>
        </div>
    @endif

    {{-- Search / Filters --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-3 sm:px-6 sm:py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-bold tracking-tight text-slate-900 sm:text-base">Search and filter</h2>
                <p class="text-xs text-slate-500">Find a quotation by number, organization or status.</p>
            </div>
        </div>

        <div class="px-4 py-4 sm:px-6 sm:py-5">
            <form
                id="quotations-filter-form"
                data-ajax-list-form
                method="GET"
                action="{{ route('quotations.index') }}"
                class="oy-form"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:gap-4">
                    <div class="min-w-0 flex-1">
                        <label for="quotation-search" class="block text-sm font-semibold text-slate-800">Search</label>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            </span>
                            <input
                                id="quotation-search"
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Search by quotation number, organization name or code..."
                                autocomplete="off"
                                class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                            >
                        </div>
                    </div>

                    <div class="sm:w-56">
                        <label for="quotation-status" class="block text-sm font-semibold text-slate-800">Status</label>

                        <select id="quotation-status" name="status" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            <option value="">All statuses</option>

                            @foreach ($statuses as $quotationStatus)
                                <option
                                    value="{{ $quotationStatus }}"
                                    @selected($status === $quotationStatus)
                                >
                                    {{ ucfirst($quotationStatus) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2 sm:shrink-0">
                        <button
                            type="button"
                            id="quotations-clear-button"
                            data-list-clear
                            data-list-clear-toggle
                            class="oy-btn oy-btn-secondary min-h-10 flex-1 justify-center sm:flex-none"
                            @if ($search === '' && ! $status) style="display: none;" @endif
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                            Clear
                        </button>

                        <button type="submit" class="oy-btn oy-btn-primary min-h-10 flex-1 justify-center sm:flex-none">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    {{-- Results (refreshed in place by resources/js/quotations-index.js) --}}
    <div id="quotations-results" data-ajax-list-results>
        @include('quotations.partials.table')
    </div>

</div>
@endsection