<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/oneyard/oneyard_favicon.png') }}"
    >

    <title>@yield('title', $title ?? 'Dashboard') — Oneyard Outfitters</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 text-slate-900">

@auth
<div class="flex min-h-screen">

    {{-- Desktop Sidebar --}}
    <aside
        class="sticky top-0 hidden h-screen w-64 shrink-0 flex-col overflow-hidden border-r border-slate-200 bg-white lg:flex"
        aria-label="Application sidebar"
    >

        {{-- Brand --}}
        <div class="flex min-h-[88px] items-center border-b border-slate-200 px-6 py-4">
            <a
                href="{{ route('dashboard') }}"
                class="flex w-full items-center rounded-xl px-2 py-1 transition hover:bg-slate-50"
                aria-label="Oneyard Outfitters dashboard"
            >
                <img
                    src="{{ asset('images/oneyard/oneyard_logo.png') }}"
                    alt="Oneyard Outfitters"
                    class="h-12 w-auto max-w-[190px] object-contain"
                >
            </a>
        </div>

        {{-- Navigation --}}
        <nav
            class="min-h-0 flex-1 overflow-y-auto px-5 py-5"
            aria-label="Application navigation"
        >
            @include('layouts.partials.nav-links')
        </nav>

        {{-- Current User --}}
        <div class="oy-user-panel">

            <div class="mb-3 truncate text-sm font-medium text-slate-800">
                {{ auth()->user()->name }}
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button
                    type="submit"
                    class="oy-btn oy-btn-secondary oy-btn-block"
                >
                    Sign out
                </button>
            </form>

        </div>

    </aside>

    {{-- Mobile Navigation --}}
    <div
        id="app-mobile-menu"
        class="pointer-events-none fixed inset-0 z-[60] invisible lg:hidden"
        aria-hidden="true"
    >

        {{-- Backdrop --}}
        <button
            id="app-mobile-backdrop"
            type="button"
            class="absolute inset-0 bg-slate-950/50 opacity-0 transition-opacity duration-300"
            aria-label="Close navigation menu"
            tabindex="-1"
        ></button>

        {{-- Mobile Sidebar --}}
        <aside
            id="app-mobile-sidebar"
            class="absolute left-0 top-0 flex h-full w-[min(86vw,320px)] -translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-out"
            aria-label="Application navigation"
            aria-modal="true"
            role="dialog"
        >

            {{-- Sidebar Header --}}
            <div class="flex min-h-[88px] shrink-0 items-center justify-between border-b border-slate-200 px-6 py-4">

                <a
                    href="{{ route('dashboard') }}"
                    class="flex items-center rounded-xl px-1 py-1 transition hover:bg-slate-50"
                    aria-label="Oneyard Outfitters dashboard"
                >
                    <img
                        src="{{ asset('images/oneyard/oneyard_logo.png') }}"
                        alt="Oneyard Outfitters"
                        class="h-11 w-auto max-w-[175px] object-contain"
                    >
                </a>

                {{-- Close --}}
                <button
                    id="app-mobile-menu-close"
                    type="button"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-950"
                    aria-label="Close navigation menu"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 6l12 12M18 6L6 18"
                        />
                    </svg>
                </button>

            </div>

            {{-- Navigation --}}
            <nav
                class="flex-1 overflow-y-auto px-4 py-5"
                aria-label="Application navigation"
            >
                @include('layouts.partials.nav-links', ['mobile' => true])
            </nav>

            {{-- Mobile User --}}
            <div class="border-t border-slate-200 p-4">

                <div class="mb-3 truncate text-sm font-medium text-slate-800">
                    {{ auth()->user()->name }}
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button
                        type="submit"
                        class="oy-btn oy-btn-secondary oy-btn-block"
                    >
                        Sign out
                    </button>
                </form>

            </div>

        </aside>
    </div>

    {{-- Main Application Area --}}
    <div class="oy-main flex min-w-0 flex-1 flex-col">

        {{-- Top Header --}}
        <header
            class="oy-topbar sticky top-0 z-50 px-4 sm:px-6 lg:px-8"
        >

            <div class="flex min-w-0 items-center gap-4">

                {{-- Mobile Menu Button --}}
                <button
                    id="app-mobile-menu-open"
                    type="button"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-950 transition hover:border-slate-300 hover:bg-slate-50 lg:hidden"
                    aria-label="Open navigation menu"
                    aria-controls="app-mobile-sidebar"
                    aria-expanded="false"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>
                </button>

                {{-- Mobile Brand --}}
                <a
                    href="{{ route('dashboard') }}"
                    class="flex min-w-0 items-center lg:hidden"
                    aria-label="Oneyard Outfitters dashboard"
                >
                    <img
                        src="{{ asset('images/oneyard/oneyard_logo.png') }}"
                        alt="Oneyard Outfitters"
                        class="h-10 w-auto max-w-[160px] object-contain"
                    >
                </a>

                <div class="hidden min-w-0 lg:block">
                    <h1 class="text-lg font-semibold text-slate-900">
                        {{ $title ?? 'Dashboard' }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-3">

                @include('layouts.partials.notification-bell')

                <div class="hidden text-right sm:block">
                    <div class="text-sm font-medium text-slate-900">
                        {{ auth()->user()->name }}
                    </div>

                    <div class="text-xs text-slate-500">
                        {{ auth()->user()->email }}
                    </div>
                </div>

                <div
                    class="oy-avatar oy-avatar-round"
                    aria-label="{{ auth()->user()->name }}"
                >
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

            </div>

        </header>

        {{-- Success Message --}}
        @if(session('status'))
            <div class="flex items-start gap-3 border-b border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 sm:px-6 lg:px-8" role="status">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/></svg>
                <span class="min-w-0 break-words">{{ session('status') }}</span>
            </div>
        @endif

        {{-- Validation / Error Message --}}
        @if($errors->any())
            <div class="flex items-start gap-3 border-b border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:px-6 lg:px-8" role="alert">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                <span class="min-w-0 break-words">{{ $errors->first() }}</span>
            </div>
        @endif

        {{-- Page Content --}}
        <main class="oy-content min-h-0 flex-1">

            {{ $slot ?? '' }}

            @yield('content')

        </main>

    </div>

</div>


@else
    {{-- Guest Authentication Shell --}}
    <div class="flex min-h-screen flex-col bg-slate-100">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex min-h-[88px] max-w-6xl items-center px-5 py-4 sm:px-8">
                <a href="{{ route('login') }}"
                   class="inline-flex items-center rounded-xl px-2 py-1 transition hover:bg-slate-50"
                   aria-label="Oneyard Outfitters sign in">
                    <img
                        src="{{ asset('images/oneyard/oneyard_logo.png') }}"
                        alt="Oneyard Outfitters"
                        class="h-12 w-auto max-w-[190px] object-contain"
                    >
                </a>
            </div>
        </header>

        <main class="flex flex-1 items-start justify-center px-4 py-10 sm:items-center sm:px-6 sm:py-14">
            <div class="w-full max-w-md">
                @yield('content')
            </div>
        </main>

        <footer class="px-4 pb-6 text-center text-xs text-slate-500">
            Oneyard Outfitters · Secure account access
        </footer>
    </div>
@endauth

{{-- Back to top --}}
<button
    id="app-back-to-top"
    type="button"
    class="invisible fixed right-4 z-40 inline-flex h-11 w-11 translate-y-2 items-center justify-center rounded-xl bg-slate-900 text-white opacity-0 shadow-lg ring-1 ring-white/10 transition duration-200 hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-300 sm:right-6"
    style="bottom: calc(1rem + env(safe-area-inset-bottom, 0px));"
    aria-label="Back to top"
    aria-hidden="true"
    tabindex="-1"
>
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 19V5M5 12l7-7 7 7"/>
    </svg>
</button>

<script>
(function () {
    // Guard against a second copy running (for example a stale bundle).
    if (window.__backToTopReady) {
        return;
    }
    window.__backToTopReady = true;

    var button = document.getElementById('app-back-to-top');

    if (!button) {
        return;
    }

    var threshold = 400;
    var visible = false;
    var ticking = false;

    function setVisible(show) {
        if (show === visible) {
            return;
        }

        visible = show;
        button.classList.toggle('invisible', !show);
        button.classList.toggle('opacity-0', !show);
        button.classList.toggle('translate-y-2', !show);
        button.setAttribute('aria-hidden', show ? 'false' : 'true');
        button.setAttribute('tabindex', show ? '0' : '-1');
    }

    function update() {
        ticking = false;
        var top = window.pageYOffset || document.documentElement.scrollTop || 0;
        setVisible(top > threshold);
    }

    window.addEventListener('scroll', function () {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });

    button.addEventListener('click', function () {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });

    update();
})();
</script>

</body>
</html>