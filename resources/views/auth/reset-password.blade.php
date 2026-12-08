@extends('layouts.app')

@section('title', 'Reset Password')

@section('content')
    @php
        $field = 'block w-full rounded-lg border bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1';
        $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
        $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
        $cls = fn (string $key) => $field.' '.($errors->has($key) ? $fieldBad : $fieldOk);
    @endphp

    <div class="mx-auto w-full max-w-md space-y-5">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-5 py-6 text-white sm:px-6 sm:py-7">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    Password reset
                </span>

                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight">
                    Reset password
                </h1>
                <p class="mt-2 text-xs leading-6 text-slate-300 sm:text-sm">
                    Choose a new password for your Oneyard account.
                </p>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
                @if ($errors->any())
                    <div role="alert" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        <p class="min-w-0 break-words text-sm text-red-700">{{ $errors->first() }}</p>
                    </div>
                @endif

                @if (session('status'))
                    <div role="status" class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/></svg>
                        <p class="min-w-0 break-words text-sm text-emerald-700">{{ session('status') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
                    @csrf

                    <input type="hidden" name="token"
                           value="{{ request()->route('token') ?? request()->token }}">

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-800">
                            Email address
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', request()->email) }}"
                            autocomplete="email"
                            required
                            autofocus
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            class="{{ $cls('email') }}"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-800">
                            New password
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            class="{{ $cls('password') }}"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation"
                               class="mb-1.5 block text-sm font-semibold text-slate-800">
                            Confirm new password
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="{{ $field }} {{ $fieldOk }}"
                        >
                    </div>

                    <button type="submit" class="oy-btn oy-btn-primary oy-btn-lg w-full justify-center">
                        Reset password
                    </button>
                </form>
            </div>
        </section>

        <p class="text-center text-sm text-slate-500">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Return to sign in
            </a>
        </p>
    </div>
@endsection