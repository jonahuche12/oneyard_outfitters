@extends('layouts.app')

@section('title', 'Lead Details')

@section('content')
@php
    // Same status mapping as before; only the presentation classes changed.
    $statusTone = match (strtolower((string) $lead->status)) {
        'new' => 'info',
        'contacted', 'qualified', 'in_progress' => 'warning',
        'converted', 'won' => 'success',
        'lost', 'rejected', 'closed' => 'danger',
        default => 'neutral',
    };

    $statusPill = [
        'info' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'neutral' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ][$statusTone];

    $statusHeroPill = [
        'info' => 'bg-blue-400/15 text-blue-300',
        'warning' => 'bg-amber-400/15 text-amber-300',
        'success' => 'bg-emerald-400/15 text-emerald-300',
        'danger' => 'bg-rose-400/15 text-rose-300',
        'neutral' => 'bg-white/10 text-slate-300',
    ][$statusTone];

    // Shared form-control styling.
    $field = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1';
    $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $cls = fn (string $key) => $field.' '.($errors->has($key) ? $fieldBad : $fieldOk);
    $label = 'block text-sm font-semibold text-slate-800';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Lead identity and actions --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('leads.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to Leads
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                            Lead #{{ $lead->id }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold sm:text-xs {{ $statusHeroPill }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ ucfirst($lead->status) }}
                        </span>
                    </div>

                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $lead->name }}</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">Updated {{ $lead->updated_at?->format('d M Y, h:i A') }}</p>
                </div>

                @canany(['update', 'delete'], $lead)
                    <div class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:min-w-[260px] sm:gap-3">
                        @can('update', $lead)
                            <a href="{{ route('leads.edit', $lead) }}" class="flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-2 py-2 text-center transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                                <svg class="h-5 w-5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                                <span class="text-[10px] font-bold leading-tight text-white sm:text-xs">Edit Lead</span>
                            </a>
                        @endcan

                        @can('delete', $lead)
                            <form
                                method="POST"
                                action="{{ route('leads.destroy', $lead) }}"
                                onsubmit="return confirm('Delete this lead?');"
                                class="min-w-0"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="flex min-h-[68px] w-full flex-col items-center justify-center gap-1.5 rounded-xl border border-rose-300/30 bg-rose-500/15 px-2 py-2 text-center text-rose-200 transition hover:bg-rose-500/25 focus:outline-none focus:ring-2 focus:ring-rose-300/60 sm:min-h-12 sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                    <span class="text-[10px] font-bold leading-tight sm:text-xs">Delete</span>
                                </button>
                            </form>
                        @endcan
                    </div>
                @endcanany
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

    <div class="grid grid-cols-1 gap-5 sm:gap-6 lg:grid-cols-3">

        {{-- Main column --}}
        <div class="min-w-0 space-y-5 sm:space-y-6 lg:col-span-2">

            {{-- Lead information --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900">Lead Information</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Contact and classification details submitted for this lead.</p>
                    </div>
                </div>

                <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5">
                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Email</dt>
                            <dd class="mt-1 break-all text-sm font-semibold text-slate-900">
                                @if ($lead->email)
                                    <a href="mailto:{{ $lead->email }}" class="hover:underline">{{ $lead->email }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 3h14v18H5zM8 7h8M8 11h8"/><path d="M8 15h3"/></svg></span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Phone</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                                @if ($lead->phone)
                                    <a href="tel:{{ $lead->phone }}" class="hover:underline">{{ $lead->phone }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg></span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Organization</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $lead->organization_name ?: '—' }}</dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12V4h8l10 10-8 8L3 12Z"/><path d="M7.5 8h.01"/></svg></span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Category</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $lead->category ?: '—' }}</dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Source</dt>
                            <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ ucfirst(str_replace('_', ' ', $lead->source)) }}</dd>
                        </div>
                    </div>

                    <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/></svg></span>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Status</dt>
                            <dd class="mt-1.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusPill }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ ucfirst($lead->status) }}
                                </span>
                            </dd>
                        </div>
                    </div>
                </dl>
            </section>

            @if ($lead->message)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-sky-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12Z"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Message</h2>
                            <p class="mt-0.5 text-xs text-slate-500">What the lead wrote when they got in touch.</p>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6">
                        <div class="break-words whitespace-pre-line text-sm leading-6 text-slate-700">{{ $lead->message }}</div>
                    </div>
                </section>
            @endif

            @if ($lead->notes)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-slate-50 px-4 py-4 sm:px-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Internal Notes</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Visible to staff only.</p>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6">
                        <div class="break-words whitespace-pre-line text-sm leading-6 text-slate-700">{{ $lead->notes }}</div>
                    </div>
                </section>
            @endif

        </div>

        {{-- Sidebar --}}
        <div class="min-w-0 space-y-5 sm:space-y-6">

            {{-- Ownership --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-violet-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
                    </span>
                    <h2 class="text-base font-bold text-slate-900">Ownership</h2>
                </div>

                <dl class="divide-y divide-slate-100 px-4 py-2 text-sm sm:px-6">
                    <div class="py-3.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Created by</dt>
                        <dd class="mt-1 break-words font-semibold text-slate-900">{{ $lead->createdBy?->name ?: 'Public Website' }}</dd>
                    </div>

                    <div class="py-3.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Assigned to</dt>
                        <dd class="mt-1 break-words font-semibold text-slate-900">{{ $lead->assignedTo?->name ?: 'Unassigned' }}</dd>
                    </div>

                    <div class="py-3.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Created</dt>
                        <dd class="mt-1 text-slate-800">{{ $lead->created_at?->format('d M Y, h:i A') }}</dd>
                    </div>

                    <div class="py-3.5">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Last updated</dt>
                        <dd class="mt-1 text-slate-800">{{ $lead->updated_at?->format('d M Y, h:i A') }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Assignment --}}
            @can('assign', $lead)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M19 8v6M16 11h6"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Assignment</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Choose the staff member responsible for this lead.</p>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6">
                        <form method="POST" action="{{ route('leads.assign', $lead) }}">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="assigned_to" class="{{ $label }}">Assigned to</label>

                                <select
                                    id="assigned_to"
                                    name="assigned_to"
                                    aria-invalid="{{ $errors->has('assigned_to') ? 'true' : 'false' }}"
                                    class="mt-1.5 {{ $cls('assigned_to') }}"
                                >
                                    <option value="">Unassigned</option>
                                    @foreach (\App\Models\User::query()->where('is_active', true)->orderBy('name')->get() as $user)
                                        <option value="{{ $user->id }}" @selected($lead->assigned_to === $user->id)>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('assigned_to')
                                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="oy-btn oy-btn-primary mt-4 w-full justify-center">
                                Update Assignment
                            </button>
                        </form>
                    </div>
                </section>
            @endcan

            @if ($lead->organization_id)

                {{-- Converted --}}
                <section class="overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
                    <div class="border-b border-emerald-200 bg-emerald-50/70 px-4 py-4 sm:px-6 sm:py-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg>
                            </span>

                            <div class="min-w-0">
                                <h2 class="text-base font-bold text-emerald-900">Lead Converted</h2>
                                <p class="mt-1 text-xs leading-relaxed text-emerald-800 sm:text-sm">
                                    This lead has already been converted to an organization.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6">
                        <a
                            href="{{ route('organizations.show', $lead->organization) }}"
                            class="oy-btn oy-btn-primary oy-btn-lg w-full justify-center gap-2"
                        >
                            <span>View Organization</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </div>
                </section>

            @else
                @can('convert', $lead)

                    {{-- Convert to organization --}}
                    <section class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm">
                        <div class="flex items-start gap-3 border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-4 py-4 sm:px-6">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-base font-bold text-slate-900">Convert to Organization</h2>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                    Complete the details below to turn this lead into an organization record.
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('leads.convert', $lead) }}">
                            @csrf

                            <div class="space-y-6 p-4 sm:p-6">

                                {{-- Identity --}}
                                <section>
                                    <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span>
                                        Organization Identity
                                    </h3>

                                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                        <div>
                                            <label for="convert-name" class="{{ $label }}">
                                                Organization Name <span class="text-red-500">*</span>
                                            </label>

                                            <input
                                                id="convert-name"
                                                name="name"
                                                type="text"
                                                required
                                                value="{{ old('name', $lead->organization_name ?: $lead->name) }}"
                                                placeholder="Enter organization name"
                                                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('name') }}"
                                            >

                                            @error('name')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-type" class="{{ $label }}">
                                                Organization Type <span class="text-red-500">*</span>
                                            </label>

                                            <select
                                                id="convert-type"
                                                name="type"
                                                required
                                                aria-invalid="{{ $errors->has('type') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('type') }}"
                                            >
                                                <option value="">Select type</option>

                                                @foreach ([
                                                    'school' => 'School',
                                                    'company' => 'Company',
                                                    'church' => 'Church',
                                                    'ngo' => 'NGO',
                                                    'government' => 'Government',
                                                    'association' => 'Association',
                                                    'other' => 'Other',
                                                ] as $value => $optionLabel)
                                                    <option value="{{ $value }}" @selected(old('type') === $value)>
                                                        {{ $optionLabel }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            @error('type')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-ownership" class="{{ $label }}">
                                                Ownership <span class="text-red-500">*</span>
                                            </label>

                                            <select
                                                id="convert-ownership"
                                                name="ownership"
                                                required
                                                aria-invalid="{{ $errors->has('ownership') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('ownership') }}"
                                            >
                                                <option value="">Select ownership</option>

                                                @foreach ([
                                                    'private' => 'Private',
                                                    'public' => 'Public',
                                                    'government' => 'Government',
                                                    'non_profit' => 'Non-profit',
                                                    'other' => 'Other',
                                                ] as $value => $optionLabel)
                                                    <option value="{{ $value }}" @selected(old('ownership') === $value)>
                                                        {{ $optionLabel }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            @error('ownership')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </section>

                                {{-- Contact --}}
                                <section class="border-t border-slate-100 pt-6">
                                    <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                                        Contact Information
                                    </h3>

                                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                        <div>
                                            <label for="convert-phone" class="{{ $label }}">Phone</label>

                                            <input
                                                id="convert-phone"
                                                name="phone"
                                                type="text"
                                                value="{{ old('phone', $lead->phone) }}"
                                                placeholder="Phone number"
                                                aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('phone') }}"
                                            >

                                            @error('phone')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-email" class="{{ $label }}">Email</label>

                                            <input
                                                id="convert-email"
                                                name="email"
                                                type="email"
                                                value="{{ old('email', $lead->email) }}"
                                                placeholder="name@example.com"
                                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('email') }}"
                                            >

                                            @error('email')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="sm:col-span-2 lg:col-span-1">
                                            <label for="convert-website" class="{{ $label }}">Website</label>

                                            <input
                                                id="convert-website"
                                                name="website"
                                                type="url"
                                                value="{{ old('website') }}"
                                                placeholder="https://example.com"
                                                aria-invalid="{{ $errors->has('website') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('website') }}"
                                            >

                                            @error('website')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </section>

                                {{-- Location --}}
                                <section class="border-t border-slate-100 pt-6">
                                    <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                                        Location
                                    </h3>

                                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                        <div class="sm:col-span-2 lg:col-span-1">
                                            <label for="convert-address" class="{{ $label }}">Address</label>

                                            <textarea
                                                id="convert-address"
                                                name="address"
                                                rows="3"
                                                placeholder="Enter street address"
                                                aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('address') }}"
                                            >{{ old('address') }}</textarea>

                                            @error('address')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-area" class="{{ $label }}">Area</label>

                                            <input
                                                id="convert-area"
                                                name="area"
                                                type="text"
                                                value="{{ old('area') }}"
                                                placeholder="Area"
                                                aria-invalid="{{ $errors->has('area') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('area') }}"
                                            >

                                            @error('area')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-city" class="{{ $label }}">City</label>

                                            <input
                                                id="convert-city"
                                                name="city"
                                                type="text"
                                                value="{{ old('city') }}"
                                                placeholder="City"
                                                aria-invalid="{{ $errors->has('city') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('city') }}"
                                            >

                                            @error('city')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-lga" class="{{ $label }}">LGA</label>

                                            <input
                                                id="convert-lga"
                                                name="lga"
                                                type="text"
                                                value="{{ old('lga') }}"
                                                placeholder="Local Government Area"
                                                aria-invalid="{{ $errors->has('lga') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('lga') }}"
                                            >

                                            @error('lga')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-state" class="{{ $label }}">State</label>

                                            <input
                                                id="convert-state"
                                                name="state"
                                                type="text"
                                                value="{{ old('state') }}"
                                                placeholder="State"
                                                aria-invalid="{{ $errors->has('state') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('state') }}"
                                            >

                                            @error('state')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label for="convert-country" class="{{ $label }}">Country</label>

                                            <input
                                                id="convert-country"
                                                name="country"
                                                type="text"
                                                value="{{ old('country', 'Nigeria') }}"
                                                placeholder="Country"
                                                aria-invalid="{{ $errors->has('country') ? 'true' : 'false' }}"
                                                class="mt-1.5 {{ $cls('country') }}"
                                            >

                                            @error('country')
                                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </section>

                                {{-- Notes --}}
                                <section class="border-t border-slate-100 pt-6">
                                    <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg></span>
                                        Organization Notes
                                    </h3>

                                    <div class="mt-4">
                                        <label for="convert-notes" class="{{ $label }}">Internal notes</label>

                                        <textarea
                                            id="convert-notes"
                                            name="notes"
                                            rows="4"
                                            placeholder="Add any useful internal notes..."
                                            aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
                                            class="mt-1.5 {{ $cls('notes') }}"
                                        >{{ old('notes') }}</textarea>

                                        <p class="mt-1.5 text-xs text-slate-500">Optional. Visible to staff only.</p>

                                        @error('notes')
                                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </section>

                            </div>

                            <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-6">
                                <button type="submit" class="oy-btn oy-btn-primary oy-btn-lg w-full justify-center gap-2">
                                    <span>Convert Lead to Organization</span>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </button>

                                <p class="mt-3 text-center text-xs text-slate-500">
                                    Required fields are marked with <span class="text-red-500">*</span>
                                </p>
                            </div>
                        </form>
                    </section>

                @endcan
            @endif

        </div>
    </div>
</div>
@endsection