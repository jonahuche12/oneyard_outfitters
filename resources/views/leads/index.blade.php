@extends('layouts.app')

@section('title', 'Leads')

@section('content')
@php
    // Same status mapping as before; only the presentation classes changed.
    $statusPill = function ($status) {
        $tone = match (strtolower((string) $status)) {
            'new' => 'info',
            'contacted', 'qualified', 'in_progress' => 'warning',
            'converted', 'won' => 'success',
            'lost', 'rejected', 'closed' => 'danger',
            default => 'neutral',
        };

        return [
            'info' => 'bg-blue-50 text-blue-700 ring-blue-200',
            'warning' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'danger' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'neutral' => 'bg-slate-100 text-slate-600 ring-slate-200',
        ][$tone];
    };
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and primary action --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                        Enquiries
                    </span>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Leads</h1>
                    <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                        Manage enquiries and move qualified prospects into organizations.
                    </p>
                </div>

                @can('create', App\Models\Lead::class)
                    <a href="{{ route('leads.create') }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:w-auto">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                        Add Lead
                    </a>
                @endcan
            </div>
        </div>
    </section>

    {{-- Feedback --}}
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Search --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('leads.index') }}" class="p-3 sm:p-5">
            <label for="lead-search" class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>
                Search
            </label>

            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                <input
                    id="lead-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name, email, phone, organization or category..."
                    class="block w-full min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >

                <div class="flex flex-col gap-2 sm:flex-row sm:shrink-0">
                    @if ($search !== '')
                        <a href="{{ route('leads.index') }}" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">
                            Clear
                        </a>
                    @endif

                    <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                        Search
                    </button>
                </div>
            </div>
        </form>
    </section>

    {{-- Leads list --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-violet-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-slate-900">All leads</h2>
                <p class="mt-0.5 text-xs text-slate-500">Open a lead to assign it, update it or convert it.</p>
            </div>
        </div>

        @if ($leads->isEmpty())
            <div class="p-3 sm:p-5">
                <div class="rounded-xl border border-dashed border-violet-200 bg-violet-50/40 px-4 py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-violet-100 text-violet-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No leads found</p>
                    <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                        @if ($search !== '')
                            Nothing matches your search. Try different words or clear the search.
                        @else
                            New enquiries from the website and manually added leads will appear here.
                        @endif
                    </p>
                </div>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @foreach ($leads as $lead)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('leads.show', $lead) }}" class="break-words text-sm font-bold text-slate-900 hover:underline">
                                    {{ $lead->name }}
                                </a>
                                <p class="mt-0.5 break-all text-xs text-slate-500">{{ $lead->email ?: $lead->phone }}</p>
                                @if ($lead->category)
                                    <p class="mt-0.5 break-words text-xs text-slate-500">{{ $lead->category }}</p>
                                @endif
                            </div>

                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusPill($lead->status) }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ ucfirst($lead->status) }}
                            </span>
                        </div>

                        <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Organization</span>
                                <span class="break-words text-right font-medium text-slate-800">{{ $lead->organization_name ?: '—' }}</span>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Assigned</span>
                                <span class="break-words text-right font-medium text-slate-800">
                                    @if ($lead->assignedTo)
                                        {{ $lead->assignedTo->name }}
                                    @else
                                        <span class="font-normal text-slate-400">Unassigned</span>
                                    @endif
                                </span>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Updated</span>
                                <span class="text-right font-medium text-slate-800">{{ $lead->updated_at?->format('d M Y, h:i A') }}</span>
                            </div>
                        </div>

                        <a href="{{ route('leads.show', $lead) }}" class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            View
                        </a>
                    </article>
                @endforeach
            </div>

            {{-- Tablet and desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Lead</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Organization</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Assigned</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Updated</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($leads as $lead)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <a href="{{ route('leads.show', $lead) }}" class="font-semibold text-slate-900 hover:underline">
                                        {{ $lead->name }}
                                    </a>

                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ $lead->email ?: $lead->phone }}
                                    </div>

                                    @if ($lead->category)
                                        <div class="mt-0.5 text-xs text-slate-500">
                                            {{ $lead->category }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-slate-700">
                                    {{ $lead->organization_name ?: '—' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusPill($lead->status) }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        {{ ucfirst($lead->status) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-slate-700">
                                    @if ($lead->assignedTo)
                                        {{ $lead->assignedTo->name }}
                                    @else
                                        <span class="text-slate-400">Unassigned</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                    {{ $lead->updated_at?->format('d M Y, h:i A') }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="{{ route('leads.show', $lead) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($leads->hasPages())
            <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                {{ $leads->links() }}
            </div>
        @endif
    </section>
</div>
@endsection