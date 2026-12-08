@extends('layouts.app')

@section('content')
@php
    $pillBase = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset';
    $chipBase = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1';
@endphp

<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Staff identity and primary action --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('staff.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to Staff
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-2xl font-bold text-white">
                        {{ strtoupper(substr($staff->name, 0, 1)) }}
                    </span>

                    <div class="min-w-0">
                        @if ($staff->is_active)
                            <span class="rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold text-emerald-300 sm:text-xs">Active</span>
                        @else
                            <span class="rounded-full bg-rose-400/15 px-2.5 py-1 text-[10px] font-bold text-rose-300 sm:text-xs">Inactive</span>
                        @endif

                        <h1 class="mt-2 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $staff->name }}</h1>
                        <p class="mt-1 break-all text-xs text-slate-400 sm:text-sm">{{ $staff->email }}</p>
                    </div>
                </div>

                @can('update', $staff)
                    <a href="{{ route('staff.edit', $staff) }}" class="flex min-h-[68px] w-full flex-col items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-2 py-2 text-center transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:min-h-12 sm:w-auto sm:flex-row sm:gap-2 sm:px-4 sm:py-3">
                        <svg class="h-5 w-5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                        <span class="text-[10px] font-bold leading-tight text-white sm:text-xs">Edit Staff</span>
                    </a>
                @endcan
            </div>
        </div>
    </section>

    @if (! $staff->is_active && $staff->password_set_at === null)
        @if (auth()->user()->roles()->where('slug', 'super-admin')->exists())
            <form
                method="POST"
                action="{{ route('staff.resend-onboarding', $staff) }}"
                class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5"
            >
                @csrf
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    </span>
                    <p class="min-w-0 pt-2 text-sm font-semibold text-amber-900">
                        This staff member has not set a password yet.
                    </p>
                </div>

                <button
                    type="submit"
                    class="mt-4 inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2 sm:w-auto"
                >
                    Resend Password Setup
                </button>
            </form>
        @endif
    @endif

    {{-- Feedback --}}
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('staff'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first('staff') }}
        </div>
    @endif

    {{-- Account Information and Roles --}}
    <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="{{ $chipBase }} bg-indigo-100 text-indigo-700 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
                </span>
                <h2 class="text-base font-bold text-slate-900">Account Information</h2>
            </div>

            <dl class="grid gap-3 p-3 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Full name</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $staff->name }}</dd></div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                    <div class="min-w-0"><dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Email address</dt><dd class="mt-1 break-all text-sm font-semibold text-slate-900">{{ $staff->email }}</dd></div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Account status</dt>
                        <dd class="mt-1.5">
                            @if ($staff->is_active)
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
                        </dd>
                    </div>
                </div>
            </dl>
        </section>

        {{-- Roles --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-violet-50 px-4 py-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="{{ $chipBase }} bg-violet-100 text-violet-700 ring-violet-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900">Assigned Roles</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Permissions are inherited from assigned roles.</p>
                    </div>
                </div>

                @can('assignRoles', $staff)
                    <a href="{{ route('staff.edit', $staff) }}" class="shrink-0 rounded-lg bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-800 transition hover:bg-violet-100">
                        Manage
                    </a>
                @endcan
            </div>

            <div class="flex flex-wrap gap-2 p-4 sm:p-6">
                @forelse ($staff->roles as $role)
                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                        {{ $role->name }}
                    </span>
                @empty
                    <div class="w-full rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="text-sm font-bold text-amber-900">
                            No roles assigned.
                        </p>

                        @can('assignRoles', $staff)
                            <p class="mt-1 text-xs text-amber-800">
                                Edit this account to assign an operational role.
                            </p>
                        @endcan
                    </div>
                @endforelse
            </div>
        </section>

    </div>

    {{-- Account Actions --}}
    @if (
        auth()->user()->can('activate', $staff)
        || auth()->user()->can('deactivate', $staff)
    )
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-rose-50 px-4 py-4 sm:px-6">
                <span class="{{ $chipBase }} bg-slate-100 text-slate-700 ring-slate-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Account Actions</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Control whether this staff account can access the system.</p>
                </div>
            </div>

            <div class="grid gap-2 p-3 sm:flex sm:flex-wrap sm:gap-3 sm:p-5">

                @can('activate', $staff)
                    @if (! $staff->is_active)
                        <form method="POST" action="{{ route('staff.activate', $staff) }}" class="min-w-0">
                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-50 px-4 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg>
                                Activate Account
                            </button>
                        </form>
                    @endif
                @endcan

                @can('deactivate', $staff)
                    @if ($staff->is_active)
                        @if ($staff->is(auth()->user()))
                            <p class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-600">
                                You cannot deactivate your own account.
                            </p>
                        @else
                            <form method="POST" action="{{ route('staff.deactivate', $staff) }}" class="min-w-0">
                                @csrf
                                @method('PATCH')

                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-4 text-sm font-semibold text-rose-800 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                    Deactivate Account
                                </button>
                            </form>
                        @endif
                    @endif
                @endcan

            </div>
        </section>
    @endif

</div>
@endsection