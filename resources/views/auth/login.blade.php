<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/oneyard/oneyard_favicon.png') }}"
    >

    <title>Sign In — Oneyard Outfitters</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-950">

@php
    // Presentation helpers only.
    $field = 'block w-full rounded-lg border bg-white px-4 py-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1';
    $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $cls = fn (string $key) => $field.' '.($errors->has($key) ? $fieldBad : $fieldOk);

    // The same areas named in the intro paragraph, shown as chips.
    $areas = [
        ['Organizations', '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>'],
        ['Requirements', '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16.5l9 5 9-5"/>'],
        ['Quotations', '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/>'],
        ['Orders', '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12l2 2 4-4M9 17h6"/>'],
        ['Production', '<path d="M14 3h7v7M21 3l-9 9"/><path d="M5 7a7 7 0 0 0 0 10l2 2a7 7 0 0 0 10 0"/>'],
        ['Payments', '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 14.5h.01"/>'],
        ['Delivery', '<path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/>'],
    ];
@endphp

<div class="flex min-h-screen">

    {{-- Brand panel (desktop) --}}
    <div class="hidden flex-1 items-center justify-center bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-12 lg:flex">
        <div class="max-w-lg">
            <div class="mb-8 flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-amber-400">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                </span>

                <div>
                    <div class="text-3xl font-bold tracking-tight text-white">
                        Oneyard
                    </div>

                    <div class="mt-1 text-sm font-medium uppercase tracking-[0.25em] text-slate-400">
                        Outfitters
                    </div>
                </div>
            </div>

            <h1 class="text-4xl font-semibold leading-tight text-white">
                Institutional supply,
                <span class="text-slate-400">properly organized.</span>
            </h1>

            <p class="mt-6 text-base leading-7 text-slate-400">
                Manage organizations, requirements, quotations, orders,
                production, payments and delivery from one operational system.
            </p>

            <ul class="mt-8 flex flex-wrap gap-2" aria-label="Areas covered">
                @foreach ($areas as [$areaLabel, $areaIcon])
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-slate-200">
                        <svg class="h-3.5 w-3.5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $areaIcon !!}</svg>
                        {{ $areaLabel }}
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Sign-in panel --}}
    <div class="flex w-full items-center justify-center bg-white px-5 py-10 sm:px-6 sm:py-12 lg:w-[480px]">

        <div class="w-full max-w-sm">

            {{-- Brand (mobile) --}}
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-amber-400">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                </span>

                <div>
                    <div class="text-2xl font-bold leading-none text-slate-900">
                        Oneyard
                    </div>

                    <div class="mt-1 text-xs font-medium uppercase tracking-[0.2em] text-slate-500">
                        Outfitters
                    </div>
                </div>
            </div>

            <div class="mb-7">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-indigo-700 ring-1 ring-inset ring-indigo-200">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                     Access Your Account
                </span>

                <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    Sign in
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Access your Oneyard account.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-6 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4" role="alert">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    <p class="min-w-0 break-words text-sm text-red-700">
                        {{ $errors->first() }}
                    </p>
                </div>
            @endif

            @if(session('status'))
                <div class="mb-6 flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4" role="status">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/></svg>
                    <p class="min-w-0 break-words text-sm text-emerald-700">
                        {{ session('status') }}
                    </p>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <label
                        for="email"
                        class="mb-2 block text-sm font-semibold text-slate-800"
                    >
                        Email address
                    </label>

                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        autofocus
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        class="{{ $cls('email') }}"
                    >
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <label
                            for="password"
                            class="block text-sm font-semibold text-slate-800"
                        >
                            Password
                        </label>

                        @if(Route::has('password.request'))
                            <a
                                href="{{ route('password.request') }}"
                                class="text-xs font-semibold text-indigo-700 hover:text-indigo-900 hover:underline"
                            >
                                Forgot password?
                            </a>
                        @endif
                    </div>

                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        class="{{ $cls('password') }}"
                    >
                </div>

                <label class="flex items-center gap-3">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    >

                    <span class="text-sm text-slate-600">
                        Remember me
                    </span>
                </label>

                <button
                    type="submit"
                    class="oy-btn oy-btn-primary oy-btn-lg w-full justify-center"
                >
                    Sign in
                </button>
            </form>

            <p class="mt-8 flex items-start justify-center gap-2 text-center text-xs leading-5 text-slate-400">
                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/></svg>
                <span>
                    Accounts are created and managed by authorized
                    Oneyard administrators.
                </span>
            </p>

        </div>

    </div>

</div>

</body>
</html>