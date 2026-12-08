@extends('layouts.app')

@section('content')
@php
    // Presentation helpers only.
    $pillBase = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset';
    $pill = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'neutral' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];

    $tile = 'flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-2 py-2 text-center transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3';
    $tileOff = 'flex min-h-[68px] w-full cursor-not-allowed flex-col items-center justify-center gap-1.5 rounded-xl border border-white/10 bg-white/5 px-2 py-2 text-center opacity-50 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3';
    $tileLabel = 'text-[10px] font-bold leading-tight text-white sm:text-xs';

    $btnSolid = 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-indigo-700 px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-400';
    $btnSolidOff = 'inline-flex min-h-9 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg bg-indigo-700 px-3 text-xs font-semibold text-white opacity-50';
    $btnSoft = 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-300';
    $btnGhost = 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-3 text-xs font-semibold text-slate-800 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-300';

    $headBase = 'flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6';
    $chipBase = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1';

    $stats = [
        ['label' => 'Contacts', 'count' => $organization->contacts_count, 'card' => 'border-violet-100 bg-gradient-to-br from-violet-50 to-white', 'chip' => 'bg-violet-100 text-violet-700', 'text' => 'text-violet-700', 'value' => 'text-violet-950', 'icon' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/>'],
        ['label' => 'Assessments', 'count' => $organization->assessments_count, 'card' => 'border-indigo-100 bg-gradient-to-br from-indigo-50 to-white', 'chip' => 'bg-indigo-100 text-indigo-700', 'text' => 'text-indigo-700', 'value' => 'text-indigo-950', 'icon' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12l2 2 4-4M9 17h6"/>'],
        ['label' => 'Follow-ups', 'count' => $organization->follow_ups_count, 'card' => 'border-amber-100 bg-gradient-to-br from-amber-50 to-white', 'chip' => 'bg-amber-100 text-amber-700', 'text' => 'text-amber-700', 'value' => 'text-amber-950', 'icon' => '<path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12Z"/>'],
        ['label' => 'Product Specifications', 'count' => $organization->product_specifications_count, 'card' => 'border-emerald-100 bg-gradient-to-br from-emerald-50 to-white', 'chip' => 'bg-emerald-100 text-emerald-700', 'text' => 'text-emerald-700', 'value' => 'text-emerald-950', 'icon' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16.5l9 5 9-5"/>'],
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Organization identity and primary actions --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('organizations.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to Organizations
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-2xl font-bold text-white">
                        {{ strtoupper(substr($organization->name, 0, 1)) }}
                    </span>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                                {{ $organization->organization_code }}
                            </span>

                            @if ($organization->is_active)
                                <span class="rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold text-emerald-300 sm:text-xs">Active</span>
                            @else
                                <span class="rounded-full bg-rose-400/15 px-2.5 py-1 text-[10px] font-bold text-rose-300 sm:text-xs">Inactive</span>
                            @endif
                        </div>

                        <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $organization->name }}</h1>
                    </div>
                </div>

                <div class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:min-w-[420px] sm:grid-cols-3 sm:gap-3">
                    @can('create', App\Models\Assessment::class)
                        <a href="{{ route('assessments.create', ['organization_id' => $organization->id]) }}" class="{{ $tile }}">
                            <svg class="h-5 w-5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12l2 2 4-4M9 17h6"/></svg>
                            <span class="{{ $tileLabel }}">Record Assessment</span>
                        </a>
                    @endcan

                    @can('create', App\Models\Quotation::class)
                        @if (($organization->product_specifications_count ?? 0) > 0)
                            <a href="{{ route('quotations.create', ['organization_id' => $organization->id]) }}" class="group flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl bg-emerald-500 px-2 py-2 text-center text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                                <span class="text-[10px] font-bold leading-tight sm:text-xs">Create Quotation</span>
                            </a>
                        @else
                            <button
                                type="button"
                                disabled
                                aria-disabled="true"
                                title="Add at least one product specification before creating a quotation."
                                class="flex min-h-[68px] w-full cursor-not-allowed flex-col items-center justify-center gap-1.5 rounded-xl bg-emerald-500/20 px-2 py-2 text-center text-emerald-200 opacity-60 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                                <span class="text-[10px] font-bold leading-tight sm:text-xs">Create Quotation</span>
                            </button>
                        @endif
                    @endcan

                    @can('update', $organization)
                        <a href="{{ route('organizations.edit', $organization) }}" class="{{ $tile }}">
                            <svg class="h-5 w-5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                            <span class="{{ $tileLabel }}">Edit Organization</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </section>

    {{-- Feedback --}}
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Identity and Contact --}}
    <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="{{ $chipBase }} bg-indigo-100 text-indigo-700 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                </span>
                <h2 class="text-base font-bold text-slate-900">Organization Identity</h2>
            </div>

            <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 9h14M5 15h14M10 4 8 20M16 4l-2 16"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Organization code</dt><dd class="mt-1 break-words font-mono text-sm font-semibold text-slate-900">{{ $organization->organization_code }}</dd></div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Organization name</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $organization->name }}</dd></div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12V4h8l10 10-8 8L3 12Z"/><path d="M7.5 8h.01"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Type</dt><dd class="mt-1 break-words text-sm font-semibold capitalize text-slate-900">{{ str_replace('_', ' ', $organization->type) }}</dd></div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Ownership</dt><dd class="mt-1 break-words text-sm font-semibold capitalize text-slate-900">{{ str_replace('_', ' ', $organization->ownership) }}</dd></div>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-sky-50 px-4 py-4 sm:px-6">
                <span class="{{ $chipBase }} bg-sky-100 text-sky-700 ring-sky-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <h2 class="text-base font-bold text-slate-900">Contact Information</h2>
            </div>

            <dl class="grid gap-3 p-3 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 3h14v18H5zM8 7h8M8 11h8"/><path d="M8 15h3"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Phone</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            @if ($organization->phone)
                                <a href="tel:{{ $organization->phone }}" class="hover:underline">{{ $organization->phone }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Email</dt>
                        <dd class="mt-1 break-all text-sm font-semibold text-slate-900">
                            @if ($organization->email)
                                <a href="mailto:{{ $organization->email }}" class="hover:underline">{{ $organization->email }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-cyan-100 bg-cyan-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-cyan-700">Website</dt><dd class="mt-1 break-all text-sm font-semibold text-slate-900">{{ $organization->website ?: '—' }}</dd></div>
                </div>
            </dl>
        </section>

    </div>

    {{-- Location --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-amber-50 px-4 py-4 sm:px-6">
            <span class="{{ $chipBase }} bg-amber-100 text-amber-700 ring-amber-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            </span>
            <h2 class="text-base font-bold text-slate-900">Location</h2>
        </div>

        <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5 lg:grid-cols-3">
            <div class="min-w-0 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:p-4 lg:col-span-3">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Address</dt>
                <dd class="mt-1 break-words whitespace-pre-line text-sm font-semibold text-slate-900">{{ $organization->address ?: '—' }}</dd>
            </div>

            <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Area / Neighbourhood</dt>
                <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $organization->area ?: '—' }}</dd>
            </div>

            <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">City</dt>
                <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $organization->city ?: '—' }}</dd>
            </div>

            <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">LGA</dt>
                <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $organization->lga ?: '—' }}</dd>
            </div>

            <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">State</dt>
                <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $organization->state ?: '—' }}</dd>
            </div>

            <div class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Country</dt>
                <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $organization->country ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    {{-- Notes --}}
    @if ($organization->notes)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-violet-50 px-4 py-4 sm:px-6">
                <span class="{{ $chipBase }} bg-violet-100 text-violet-700 ring-violet-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <h2 class="text-base font-bold text-slate-900">Notes</h2>
            </div>

            <div class="p-4 sm:p-6">
                <p class="break-words whitespace-pre-line text-sm leading-6 text-slate-700">{{ $organization->notes }}</p>
            </div>
        </section>
    @endif

    {{-- Related Records --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
            <span class="{{ $chipBase }} bg-emerald-100 text-emerald-700 ring-emerald-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-slate-900">Related Records</h2>
                <p class="mt-0.5 text-xs text-slate-500">Records connected to this organization.</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 p-3 sm:gap-4 sm:p-5 lg:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="min-w-0 rounded-xl border p-3 shadow-sm sm:p-4 {{ $stat['card'] }}">
                    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide {{ $stat['text'] }}">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $stat['chip'] }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $stat['icon'] !!}</svg></span>
                        <span class="min-w-0 break-words">{{ $stat['label'] }}</span>
                    </p>
                    <p class="mt-2 text-2xl font-bold tracking-tight {{ $stat['value'] }}">{{ $stat['count'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Assessments --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-indigo-50">
            <div class="flex items-center gap-3">
                <span class="{{ $chipBase }} bg-indigo-100 text-indigo-700 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12l2 2 4-4M9 17h6"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Assessments</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Commercial and procurement intelligence recorded for this organization.</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('viewAny', App\Models\Assessment::class)
                    <a href="{{ route('assessments.index') }}" class="{{ $btnGhost }}">View All Assessments</a>
                @endcan

                @can('create', App\Models\Assessment::class)
                    <a href="{{ route('assessments.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                        Record Assessment
                    </a>
                @endcan
            </div>
        </div>

        @if ($organizationAssessments->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($organizationAssessments as $assessment)
                    <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6 sm:py-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @can('view', $assessment)
                                    <a href="{{ route('assessments.show', $assessment) }}" class="font-semibold text-slate-900 hover:underline">
                                        Assessment — {{ $assessment->assessment_date->format('d M Y') }}
                                    </a>
                                @else
                                    <span class="font-semibold text-slate-900">
                                        Assessment — {{ $assessment->assessment_date->format('d M Y') }}
                                    </span>
                                @endcan

                                @if ($assessment->status === 'completed')
                                    <span class="{{ $pillBase }} {{ $pill['success'] }}">Completed</span>
                                @else
                                    <span class="{{ $pillBase }} {{ $pill['warning'] }}">Draft</span>
                                @endif
                            </div>

                            <p class="mt-2 line-clamp-2 break-words text-sm leading-6 text-slate-600">
                                {{ $assessment->needs }}
                            </p>

                            <div class="mt-2 text-xs text-slate-500">
                                Assessed by:
                                {{ $assessment->assessedBy?->name ?? 'Staff member removed' }}

                                @if ($assessment->estimated_budget !== null)
                                    <span class="mx-1 text-slate-300">•</span>
                                    Budget: ₦{{ number_format((float) $assessment->estimated_budget, 2) }}
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2">
                            @can('view', $assessment)
                                <a href="{{ route('assessments.show', $assessment) }}" class="{{ $btnSoft }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </a>
                            @endcan

                            @can('update', $assessment)
                                <a href="{{ route('assessments.edit', $assessment) }}" class="{{ $btnGhost }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/></svg>
                                    Edit
                                </a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($organizationAssessments->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                    {{ $organizationAssessments->links() }}
                </div>
            @endif
        @else
            <div class="p-3 sm:p-5">
                <div class="rounded-xl border border-dashed border-indigo-200 bg-indigo-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-100 text-indigo-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12l2 2 4-4M9 17h6"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No assessments recorded.</p>
                    <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                        Record an assessment to capture this organization's current needs and procurement situation.
                    </p>

                    @can('create', App\Models\Assessment::class)
                        <a href="{{ route('assessments.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }} mt-4">
                            Record First Assessment
                        </a>
                    @endcan
                </div>
            </div>
        @endif
    </section>

    {{-- Follow-ups --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-amber-50">
            <div class="flex items-center gap-3">
                <span class="{{ $chipBase }} bg-amber-100 text-amber-700 ring-amber-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12Z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Follow-ups</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Historical interactions, outcomes and next actions for this organization.</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('viewAny', App\Models\FollowUp::class)
                    <a href="{{ route('follow-ups.index') }}" class="{{ $btnGhost }}">View All Follow-ups</a>
                @endcan

                @can('create', App\Models\FollowUp::class)
                    <a href="{{ route('follow-ups.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                        Record Follow-up
                    </a>
                @endcan
            </div>
        </div>

        @if ($organizationFollowUps->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($organizationFollowUps as $followUp)
                    <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6 sm:py-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @can('view', $followUp)
                                    <a href="{{ route('follow-ups.show', $followUp) }}" class="font-semibold text-slate-900 hover:underline">
                                        {{ $followUp->subject }}
                                    </a>
                                @else
                                    <span class="font-semibold text-slate-900">{{ $followUp->subject }}</span>
                                @endcan

                                @if ($followUp->status === 'completed')
                                    <span class="{{ $pillBase }} {{ $pill['success'] }}">Completed</span>
                                @elseif ($followUp->status === 'cancelled')
                                    <span class="{{ $pillBase }} {{ $pill['neutral'] }}">Cancelled</span>
                                @else
                                    <span class="{{ $pillBase }} {{ $pill['warning'] }}">Open</span>
                                @endif
                            </div>

                            <p class="mt-2 line-clamp-2 break-words text-sm leading-6 text-slate-600">
                                {{ $followUp->outcome }}
                            </p>

                            <div class="mt-2 text-xs text-slate-500">
                                {{ ucfirst($followUp->type) }}
                                <span class="mx-1 text-slate-300">•</span>
                                {{ $followUp->follow_up_date->format('d M Y, h:i A') }}

                                @if ($followUp->contact)
                                    <span class="mx-1 text-slate-300">•</span>
                                    {{ $followUp->contact->first_name }}
                                    {{ $followUp->contact->last_name }}
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2">
                            @can('view', $followUp)
                                <a href="{{ route('follow-ups.show', $followUp) }}" class="{{ $btnSoft }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </a>
                            @endcan

                            @can('update', $followUp)
                                <a href="{{ route('follow-ups.edit', $followUp) }}" class="{{ $btnGhost }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/></svg>
                                    Edit
                                </a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($organizationFollowUps->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                    {{ $organizationFollowUps->links() }}
                </div>
            @endif
        @else
            <div class="p-3 sm:p-5">
                <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12Z"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No follow-ups recorded.</p>
                    <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">Record the first interaction with this organization.</p>

                    @can('create', App\Models\FollowUp::class)
                        <a href="{{ route('follow-ups.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }} mt-4">
                            Record First Follow-up
                        </a>
                    @endcan
                </div>
            </div>
        @endif
    </section>

    <!-- QUOTATIONS_SECTION -->
    {{-- Quotations --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-emerald-50">
            <div class="flex items-center gap-3">
                <span class="{{ $chipBase }} bg-emerald-100 text-emerald-700 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Quotations</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Commercial quotations generated for this organization.</p>
                </div>
            </div>

            @can('create', App\Models\Quotation::class)
                @if (($organization->product_specifications_count ?? 0) > 0)
                    <a href="{{ route('quotations.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                        Create Quotation
                    </a>
                @else
                    <button
                        type="button"
                        disabled
                        aria-disabled="true"
                        title="Add at least one product specification before creating a quotation."
                        class="{{ $btnSolidOff }}"
                    >
                        Create Quotation
                    </button>
                @endif
            @endcan
        </div>

        <div id="organization-quotations-content" class="p-3 sm:p-5">
            @include('organizations.partials.quotations', [
                'organization' => $organization,
                'organizationQuotations' => $organizationQuotations,
            ])
        </div>
    </div>

    <!-- PRODUCT_SPECIFICATIONS_SECTION -->
    {{-- Product Specifications --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-violet-50">
            <div class="flex items-center gap-3">
                <span class="{{ $chipBase }} bg-violet-100 text-violet-700 ring-violet-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16.5l9 5 9-5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Product Specifications</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Production requirements collected from this organization.</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('viewAny', App\Models\ProductSpecification::class)
                    <a href="{{ route('product-specifications.index', ['search' => $organization->organization_code]) }}" class="{{ $btnGhost }}">View All</a>
                @endcan

                @can('create', App\Models\ProductSpecification::class)
                    <a href="{{ route('product-specifications.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                        Add Specification
                    </a>
                @endcan
            </div>
        </div>

        @if ($organizationProductSpecifications->isNotEmpty())
            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @foreach ($organizationProductSpecifications as $specification)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h4 class="break-words text-sm font-bold text-slate-900">{{ $specification->item_name }}</h4>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $specification->unit }}</p>
                            </div>

                            @if ($specification->status === 'confirmed')
                                <span class="{{ $pillBase }} shrink-0 {{ $pill['success'] }}">Confirmed</span>
                            @elseif ($specification->status === 'cancelled')
                                <span class="{{ $pillBase }} shrink-0 {{ $pill['danger'] }}">Cancelled</span>
                            @else
                                <span class="{{ $pillBase }} shrink-0 {{ $pill['warning'] }}">Draft</span>
                            @endif
                        </div>

                        <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                            <div class="flex items-start justify-between gap-3"><span class="text-slate-500">Type</span><span class="text-right font-medium text-slate-800">{{ ucwords(str_replace('_', ' ', $specification->product_type)) }}</span></div>
                            <div class="flex items-start justify-between gap-3"><span class="text-slate-500">Date</span><span class="text-right font-medium text-slate-800">{{ $specification->specification_date?->format('d M Y') }}</span></div>
                            <div class="flex items-start justify-between gap-3"><span class="text-slate-500">Unit price</span><span class="text-right font-medium tabular-nums text-slate-800">{{ number_format((float) $specification->unit_price, 2) }}</span></div>
                            <div class="flex items-start justify-between gap-3"><span class="text-slate-500">Artifacts</span><span class="text-right font-medium text-slate-800">{{ $specification->artifacts_count }}</span></div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            @can('view', $specification)
                                <a href="{{ route('product-specifications.show', $specification) }}" class="{{ $btnSoft }} flex-1">View</a>
                            @endcan

                            @can('update', $specification)
                                <a href="{{ route('product-specifications.edit', $specification) }}" class="{{ $btnGhost }} flex-1">Edit</a>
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
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Item</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Type</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Date</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Unit Price</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Artifacts</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($organizationProductSpecifications as $specification)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $specification->item_name }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ $specification->unit }}</div>
                                </td>

                                <td class="px-4 py-3 text-slate-700">{{ ucwords(str_replace('_', ' ', $specification->product_type)) }}</td>

                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $specification->specification_date?->format('d M Y') }}</td>

                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-slate-700">{{ number_format((float) $specification->unit_price, 2) }}</td>

                                <td class="px-4 py-3 text-slate-700">{{ $specification->artifacts_count }}</td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($specification->status === 'confirmed')
                                        <span class="{{ $pillBase }} {{ $pill['success'] }}">Confirmed</span>
                                    @elseif ($specification->status === 'cancelled')
                                        <span class="{{ $pillBase }} {{ $pill['danger'] }}">Cancelled</span>
                                    @else
                                        <span class="{{ $pillBase }} {{ $pill['warning'] }}">Draft</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        @can('view', $specification)
                                            <a href="{{ route('product-specifications.show', $specification) }}" class="{{ $btnSoft }}">View</a>
                                        @endcan

                                        @can('update', $specification)
                                            <a href="{{ route('product-specifications.edit', $specification) }}" class="{{ $btnGhost }}">Edit</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($organizationProductSpecifications->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                    {{ $organizationProductSpecifications->links() }}
                </div>
            @endif
        @else
            <div class="p-3 sm:p-5">
                <div class="rounded-xl border border-dashed border-violet-200 bg-violet-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-violet-100 text-violet-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16.5l9 5 9-5"/></svg></span>
                    <h3 class="mt-3 text-sm font-bold text-slate-700">No production specifications recorded</h3>

                    <p class="mx-auto mt-1 max-w-lg text-xs text-slate-500">
                        Capture the organization's product requirements, materials,
                        designs, sizing, branding and quality requirements before production.
                    </p>

                    @can('create', App\Models\ProductSpecification::class)
                        <a href="{{ route('product-specifications.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }} mt-4">
                            Record First Specification
                        </a>
                    @endcan
                </div>
            </div>
        @endif
    </div>

    {{-- Contacts --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-sky-50">
            <div class="flex items-center gap-3">
                <span class="{{ $chipBase }} bg-sky-100 text-sky-700 ring-sky-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Contacts</h2>
                    <p class="mt-0.5 text-xs text-slate-500">People who represent or work with this organization.</p>
                </div>
            </div>

            @can('create', App\Models\Contact::class)
                <a href="{{ route('contacts.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                    Add Contact
                </a>
            @endcan
        </div>

        @if ($organizationContacts->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($organizationContacts as $contact)
                    <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('contacts.show', $contact) }}" class="break-words font-semibold text-slate-900 hover:underline">
                                    {{ $contact->first_name }}
                                    {{ $contact->middle_name }}
                                    {{ $contact->last_name }}
                                </a>

                                @if ($contact->is_primary)
                                    <span class="{{ $pillBase }} {{ $pill['success'] }}">Primary</span>
                                @endif

                                @if (! $contact->is_active)
                                    <span class="{{ $pillBase }} {{ $pill['neutral'] }}">Inactive</span>
                                @endif
                            </div>

                            <div class="mt-1 text-sm text-slate-500">
                                {{ $contact->position ?: 'Organization contact' }}
                            </div>

                            <div class="mt-2 break-words text-sm text-slate-600">
                                {{ $contact->phone }}

                                @if ($contact->email)
                                    <span class="mx-1 text-slate-300">•</span>
                                    <span class="break-all">{{ $contact->email }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2">
                            @can('view', $contact)
                                <a href="{{ route('contacts.show', $contact) }}" class="{{ $btnSoft }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </a>
                            @endcan

                            @can('update', $contact)
                                <a href="{{ route('contacts.edit', $contact) }}" class="{{ $btnGhost }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/></svg>
                                    Edit
                                </a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($organizationContacts->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                    {{ $organizationContacts->links() }}
                </div>
            @endif
        @else
            <div class="p-3 sm:p-5">
                <div class="rounded-xl border border-dashed border-sky-200 bg-sky-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-sky-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No contacts recorded.</p>
                    <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">Add the first contact for this organization.</p>

                    @can('create', App\Models\Contact::class)
                        <a href="{{ route('contacts.create', ['organization_id' => $organization->id]) }}" class="{{ $btnSolid }} mt-4">
                            Add First Contact
                        </a>
                    @endcan
                </div>
            </div>
        @endif
    </section>

    {{-- Organization Actions --}}
    @canany(['activate', 'deactivate', 'export'], $organization)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-rose-50 px-4 py-4 sm:px-6">
                <span class="{{ $chipBase }} bg-slate-100 text-slate-700 ring-slate-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Organization Actions</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Manage organization status and export structured intelligence data for analysis.</p>
                </div>
            </div>

            <div class="grid gap-2 p-3 sm:flex sm:flex-wrap sm:gap-3 sm:p-5">

                @can('export', $organization)
                    <a
                        href="{{ route('organizations.export-intelligence', $organization) }}"
                        class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100"
                        title="Download organization data without images or artifact files"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
                        Export Intelligence Data
                    </a>
                @endcan

                @can('activate', $organization)
                    @if (! $organization->is_active)
                        <form method="POST" action="{{ route('organizations.activate', $organization) }}" class="min-w-0">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg>
                                Activate Organization
                            </button>
                        </form>
                    @endif
                @endcan

                @can('deactivate', $organization)
                    @if ($organization->is_active)
                        <form method="POST" action="{{ route('organizations.deactivate', $organization) }}" class="min-w-0">
                            @csrf
                            @method('PATCH')

                            <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-3 text-xs font-semibold text-rose-800 transition hover:bg-rose-100">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                Deactivate Organization
                            </button>
                        </form>
                    @endif
                @endcan

            </div>
        </section>
    @endcanany

</div>
@endsection