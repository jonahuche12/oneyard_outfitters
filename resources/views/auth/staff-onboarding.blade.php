@extends('layouts.app')

@section('title', ($isPartner ?? false) ? 'Set Up Partner Account' : 'Set Up Staff Account')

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
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    {{ ($isPartner ?? false) ? 'Arbitrage partner account' : 'Staff account' }}
                </span>

                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight">
                    {{ ($isPartner ?? false) ? 'Set up your partner account' : 'Set up your staff account' }}
                </h1>
                <p class="mt-2 text-xs leading-6 text-slate-300 sm:text-sm">
                    Create a password for
                    <span class="break-all font-semibold text-white">{{ $email }}</span>.
                    This one-use link expires after 24 hours.
                </p>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
                @if ($errors->any())
                    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <p class="text-sm font-semibold text-red-800">
                            Please correct the following:
                        </p>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST"
                      action="{{ route('staff.onboarding.store', ['token' => $token]) }}"
                      class="space-y-5">
                    @csrf

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-800">
                            New password
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            autofocus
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
                            required
                            autocomplete="new-password"
                            class="{{ $field }} {{ $fieldOk }}"
                        >
                    </div>

                    <button type="submit" class="oy-btn oy-btn-primary oy-btn-lg w-full justify-center">
                        Set password
                    </button>
                </form>
            </div>
        </section>

        <p class="flex items-start justify-center gap-2 text-center text-xs leading-5 text-slate-500">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            <span>Your account becomes active as soon as you successfully set your password.</span>
        </p>
    </div>
@endsection