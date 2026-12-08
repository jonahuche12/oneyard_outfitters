@extends('layouts.app')

@section('content')
@php
    // Shared form-control styling.
    $field = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1';
    $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $cls = fn (string $key) => $field.' '.($errors->has($key) ? $fieldBad : $fieldOk);
    $lbl = 'block text-sm font-semibold text-slate-800';
    $headBase = 'flex items-start gap-3 border-b border-slate-100 px-4 py-4 sm:px-6';
    $chipBase = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1';
@endphp

<div class="mx-auto max-w-4xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('staff.show', $staff) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to {{ $staff->name }}
            </a>

            <div class="mt-3 sm:mt-4">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                    Editing
                </span>
                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Edit Staff</h1>
                <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                    Update account information, security credentials and authorized roles.
                </p>
            </div>
        </div>
    </section>

    {{-- Form --}}
    <form
        method="POST"
        action="{{ route('staff.update', $staff) }}"
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
    >
        @csrf
        @method('PUT')

        {{-- Personal Information --}}
        <section>
            <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                <span class="{{ $chipBase }} bg-indigo-100 text-indigo-700 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Personal Information</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Update the staff member's basic account information.</p>
                </div>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">

                <div>
                    <label for="name" class="{{ $lbl }}">Full name</label>

                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $staff->name) }}"
                        autocomplete="name"
                        required
                        autofocus
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('name') }}"
                    >

                    @error('name')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="{{ $lbl }}">Email address</label>

                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $staff->email) }}"
                        autocomplete="email"
                        required
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('email') }}"
                    >

                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Phone / WhatsApp --}}
                <div class="sm:col-span-2">
                    <label for="phone" class="{{ $lbl }}">Phone number (WhatsApp)</label>

                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone', $staff->phone) }}"
                        autocomplete="tel"
                        inputmode="tel"
                        aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('phone') }}"
                        placeholder="+2348012345678"
                    >

                    <p class="mt-1.5 text-xs text-slate-500">
                        International format with country code. Used for WhatsApp notifications.
                    </p>

                    @error('phone')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Security --}}
        <section class="border-t border-slate-200">
            <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-emerald-50">
                <span class="{{ $chipBase }} bg-emerald-100 text-emerald-700 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Account Security</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Change the password only when necessary. Leave both fields blank to keep the current password.
                    </p>
                </div>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">

                <div>
                    <label for="password" class="{{ $lbl }}">New password</label>

                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('password') }}"
                    >

                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="{{ $lbl }}">Confirm new password</label>

                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        class="mt-1.5 {{ $field }} {{ $fieldOk }}"
                    >
                </div>

            </div>
        </section>

        {{-- Roles --}}
        @can('assignRoles', $staff)
            <section class="border-t border-slate-200">
                <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-violet-50">
                    <span class="{{ $chipBase }} bg-violet-100 text-violet-700 ring-violet-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900">Access &amp; Roles</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Select the operational roles assigned to this staff account.
                            Permissions are inherited from these roles.
                        </p>
                    </div>
                </div>

                <div class="p-4 sm:p-6">

                    @if ($roles->isEmpty())

                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p class="text-sm font-bold text-amber-900">
                                No roles are currently available.
                            </p>

                            <p class="mt-1 text-sm text-amber-800">
                                Create or seed staff roles before assigning access.
                            </p>
                        </div>

                    @else

                        @php
                            $selectedRoles = array_map(
                                'intval',
                                old('roles', $staff->roles->pluck('id')->all())
                            );
                        @endphp

                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($roles as $role)
                                <label
                                    for="role-{{ $role->id }}"
                                    class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50"
                                >
                                    <input
                                        id="role-{{ $role->id }}"
                                        type="checkbox"
                                        name="roles[]"
                                        value="{{ $role->id }}"
                                        @checked(in_array($role->id, $selectedRoles, true))
                                        class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    >

                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-slate-900">
                                            {{ $role->name }}
                                        </span>

                                        @if ($role->description)
                                            <span class="mt-1 block text-xs leading-5 text-slate-500">
                                                {{ $role->description }}
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('roles')
                            <p class="mt-3 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        @error('roles.*')
                            <p class="mt-3 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                    @endif

                </div>
            </section>
        @endcan

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">

            <a
                href="{{ route('staff.show', $staff) }}"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 sm:w-auto"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="oy-btn oy-btn-primary w-full justify-center sm:w-auto"
            >
                Save Changes
            </button>

        </div>

    </form>
</div>
@endsection