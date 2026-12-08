@extends('layouts.app')

@section('content')
@php
    $pillBase = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset';
    $btnSoft = 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-300';
    $btnGhost = 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-300';
    $btnGood = 'inline-flex min-h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-300';
    $btnBad = 'inline-flex min-h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-3 text-xs font-semibold text-rose-800 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and primary action --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                            Organizations
                        </span>
                        <span class="rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-slate-200 sm:text-xs">
                            {{ $organizations->total() }}
                        </span>
                    </div>

                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Organizations</h1>
                    <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                        Manage schools, businesses and other organizations served by Oneyard Outfitters.
                    </p>
                </div>

                @can('create', App\Models\Organization::class)
                    <a href="{{ route('organizations.create') }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:w-auto">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                        Add Organization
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

    {{-- Search --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('organizations.index') }}" class="p-3 sm:p-5">
            <label for="organization-search" class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>
                Search
            </label>

            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                <input
                    id="organization-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by code, name, type, city or state..."
                    autocomplete="off"
                    class="block w-full min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >

                <div class="flex flex-col gap-2 sm:flex-row sm:shrink-0">
                    @if ($search !== '')
                        <a href="{{ route('organizations.index') }}" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">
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

    {{-- Organization records --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-slate-900">Organization Records</h2>
                <p class="mt-0.5 text-xs text-slate-500">View and manage organization information from the actions on each record.</p>
            </div>
        </div>

        @if ($organizations->isEmpty())
            <div class="p-3 sm:p-5">
                <div class="rounded-xl border border-dashed border-indigo-200 bg-indigo-50/40 px-4 py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-100 text-indigo-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No organizations found.</p>

                    @if ($search !== '')
                        <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                            Try another search or clear the current filter.
                        </p>

                        <a href="{{ route('organizations.index') }}" class="{{ $btnGhost }} mt-4">
                            Clear search
                        </a>
                    @else
                        <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                            Register the first organization to begin managing your institutional relationships.
                        </p>

                        @can('create', App\Models\Organization::class)
                            <a href="{{ route('organizations.create') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-indigo-700 px-3 mt-4 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-800">
                                Add Organization
                            </a>
                        @endcan
                    @endif
                </div>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @foreach ($organizations as $organization)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-sm font-bold text-indigo-700 ring-1 ring-indigo-200">
                                    {{ strtoupper(substr($organization->name, 0, 1)) }}
                                </span>

                                <div class="min-w-0">
                                    <h3 class="break-words text-sm font-bold text-slate-900">{{ $organization->name }}</h3>
                                    <p class="truncate font-mono text-xs text-slate-500">{{ $organization->organization_code }}</p>
                                </div>
                            </div>

                            @if ($organization->is_active)
                                <span class="{{ $pillBase }} shrink-0 bg-emerald-50 text-emerald-700 ring-emerald-200">Active</span>
                            @else
                                <span class="{{ $pillBase }} shrink-0 bg-rose-50 text-rose-700 ring-rose-200">Inactive</span>
                            @endif
                        </div>

                        <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Type</span>
                                <span class="text-right font-medium capitalize text-slate-800">{{ str_replace('_', ' ', $organization->type) }}</span>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Location</span>
                                <span class="text-right font-medium text-slate-800">
                                    {{ $organization->city ?: '—' }}
                                    @if ($organization->state)
                                        <span class="mt-0.5 block font-normal text-slate-500">{{ $organization->state }}</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            @can('view', $organization)
                                <a href="{{ route('organizations.show', $organization) }}" class="{{ $btnSoft }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </a>
                            @endcan

                            @can('update', $organization)
                                <a href="{{ route('organizations.edit', $organization) }}" class="{{ $btnGhost }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/></svg>
                                    Edit
                                </a>
                            @endcan

                            @can('activate', $organization)
                                @if (! $organization->is_active)
                                    <form method="POST" action="{{ route('organizations.activate', $organization) }}" class="col-span-2 min-w-0">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="{{ $btnGood }}">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg>
                                            Activate
                                        </button>
                                    </form>
                                @endif
                            @endcan

                            @can('deactivate', $organization)
                                @if ($organization->is_active)
                                    <form method="POST" action="{{ route('organizations.deactivate', $organization) }}" class="col-span-2 min-w-0">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="{{ $btnBad }}">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 12h12"/></svg>
                                            Deactivate
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Tablet and desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Organization</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Type</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Location</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($organizations as $organization)
                            <tr class="transition hover:bg-slate-50/70">
                                {{-- Organization --}}
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-sm font-bold text-indigo-700 ring-1 ring-indigo-200">
                                            {{ strtoupper(substr($organization->name, 0, 1)) }}
                                        </span>

                                        <div class="min-w-0">
                                            <div class="truncate font-semibold text-slate-900">{{ $organization->name }}</div>
                                            <div class="truncate font-mono text-xs text-slate-500">{{ $organization->organization_code }}</div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Type --}}
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="{{ $pillBase }} bg-slate-100 capitalize text-slate-600 ring-slate-200">
                                        {{ str_replace('_', ' ', $organization->type) }}
                                    </span>
                                </td>

                                {{-- Location --}}
                                <td class="px-4 py-3 text-slate-700">
                                    <div>{{ $organization->city ?: '—' }}</div>

                                    @if ($organization->state)
                                        <div class="mt-0.5 text-xs text-slate-500">{{ $organization->state }}</div>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($organization->is_active)
                                        <span class="{{ $pillBase }} bg-emerald-50 text-emerald-700 ring-emerald-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="{{ $pillBase }} bg-rose-50 text-rose-700 ring-rose-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            Inactive
                                        </span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">

                                        @can('view', $organization)
                                            <a href="{{ route('organizations.show', $organization) }}" class="{{ $btnSoft }}">View</a>
                                        @endcan

                                        @can('update', $organization)
                                            <a href="{{ route('organizations.edit', $organization) }}" class="{{ $btnGhost }}">Edit</a>
                                        @endcan

                                        @can('activate', $organization)
                                            @if (! $organization->is_active)
                                                <form method="POST" action="{{ route('organizations.activate', $organization) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit" class="{{ $btnGood }}">
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg>
                                                        Activate
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan

                                        @can('deactivate', $organization)
                                            @if ($organization->is_active)
                                                <form method="POST" action="{{ route('organizations.deactivate', $organization) }}">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit" class="{{ $btnBad }}">
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 12h12"/></svg>
                                                        Deactivate
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan

                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($organizations->hasPages())
            <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                {{ $organizations->links() }}
            </div>
        @endif
    </section>
</div>
@endsection