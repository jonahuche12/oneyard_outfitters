@extends('layouts.public')

@section('content')

{{-- ================================================================
     IMAGE MAP — WELCOME PAGE
     OY-HOME-01 — Hero / institutional supply and clothing
     OY-HOME-02 — Uniforms and clothing
     OY-HOME-03 — Institutional supplies
     OY-HOME-04 — Procurement / sourcing
     OY-HOME-05 — Production / quality / delivery
     OY-HOME-06 — Closing brand image
     (Fabrics and materials section is icon-led; no image slot required.)
     ================================================================ --}}

{{-- ================================================================
     HERO
     ================================================================ --}}
<section class="overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-20 lg:px-8 lg:py-28">
        <div class="grid items-center gap-10 lg:grid-cols-[1fr_0.9fr] lg:gap-16">

            {{-- Hero Content --}}
            <div class="min-w-0">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.18em] text-amber-400 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                    Oneyard Outfitters
                </div>

                <h1 class="mt-6 max-w-3xl break-words text-3xl font-black leading-[1.08] tracking-tight text-white sm:mt-7 sm:text-5xl lg:text-6xl">
                    Outfit your entire organization
                    <span class="text-amber-400">with one accountable supplier.</span>
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-300 sm:mt-7 sm:text-lg sm:leading-8">
                    Oneyard Outfitters supplies uniforms, clothing, bulk fabrics and materials, and institutional supplies, managed from specification and approved quotation through sourcing or production, quality inspection and delivery, so you deal with one team instead of a chain of vendors.
                </p>

                {{-- What we supply, at a glance --}}
                <ul class="mt-6 flex flex-wrap gap-2 sm:mt-7" aria-label="What we supply">
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-slate-200">
                        <svg class="h-3.5 w-3.5 text-indigo-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 3 4 6l2 4 2-1v12h8V9l2 1 2-4-4-3c-.5 1.5-2 2.5-4 2.5S8.5 4.5 8 3Z"/></svg>
                        Uniforms &amp; clothing
                    </li>
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-amber-400/10 px-3 py-1.5 text-xs font-semibold text-amber-300">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><ellipse cx="6" cy="12" rx="2.5" ry="6"/><path d="M6 6h12a2.5 6 0 0 1 0 12H6"/></svg>
                        Bulk fabrics &amp; materials
                    </li>
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-slate-200">
                        <svg class="h-3.5 w-3.5 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg>
                        Institutional supplies
                    </li>
                </ul>

                <div class="mt-8 flex flex-col gap-3 sm:mt-9 sm:flex-row">
                    <a
                        href="{{ url('/contact') }}"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-bold text-slate-950 shadow-sm transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 focus:ring-offset-slate-950"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h4"/></svg>
                        Request a Quote
                    </a>

                    <a
                        href="{{ url('/how-it-works') }}"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 focus:ring-offset-2 focus:ring-offset-slate-950"
                    >
                        See How It Works
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </div>

            {{-- ====================================================
                 HERO CAROUSEL
                 (Markup, data attributes and indicator classes are
                 unchanged so the existing carousel script keeps working.)
                 ==================================================== --}}
            <div
                class="group relative min-w-0"
                data-home-carousel
                aria-roledescription="carousel"
                aria-label="Oneyard Outfitters products and services"
            >
                <div class="relative aspect-[4/3] overflow-hidden rounded-2xl border border-white/15 bg-slate-900 shadow-2xl sm:rounded-3xl">

                    {{-- Slide 1 --}}
                    <div
                        class="absolute inset-0 opacity-100 transition-opacity duration-700 ease-in-out motion-reduce:transition-none"
                        data-carousel-slide
                        data-slide-index="0"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="1 of 5"
                    >
                        <img
                            src="{{ asset('images/oneyard/home/oy-home-01.webp') }}"
                            alt="Oneyard Outfitters institutional supply and clothing"
                            class="h-full w-full object-cover"
                            loading="eager"
                            decoding="async"
                        >

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 px-5 pb-10 pt-5 sm:px-8 sm:pb-12">
                            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-amber-400 sm:text-xs">
                                One Accountable Supplier
                            </div>

                            <p class="mt-2 text-lg font-black leading-snug text-white sm:text-2xl">
                                Uniforms, fabrics and supplies, managed end to end by one team.
                            </p>
                        </div>
                    </div>

                    {{-- Slide 2 --}}
                    <div
                        class="absolute inset-0 opacity-0 transition-opacity duration-700 ease-in-out motion-reduce:transition-none"
                        data-carousel-slide
                        data-slide-index="1"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="2 of 5"
                        aria-hidden="true"
                    >
                        <img
                            src="{{ asset('images/oneyard/home/oy-home-02.webp') }}"
                            alt="Oneyard Outfitters uniforms and clothing"
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 px-5 pb-10 pt-5 sm:px-8 sm:pb-12">
                            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-amber-400 sm:text-xs">
                                Uniforms Made to Specification
                            </div>

                            <p class="mt-2 text-lg font-black leading-snug text-white sm:text-2xl">
                                Defined garment specifications, organized sizing, consistent production.
                            </p>
                        </div>
                    </div>

                    {{-- Slide 3 --}}
                    <div
                        class="absolute inset-0 opacity-0 transition-opacity duration-700 ease-in-out motion-reduce:transition-none"
                        data-carousel-slide
                        data-slide-index="2"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="3 of 5"
                        aria-hidden="true"
                    >
                        <img
                            src="{{ asset('images/oneyard/home/oy-home-03.webp') }}"
                            alt="Oneyard Outfitters institutional supplies"
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 px-5 pb-10 pt-5 sm:px-8 sm:pb-12">
                            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-amber-400 sm:text-xs">
                                Supplies Beyond Uniforms
                            </div>

                            <p class="mt-2 text-lg font-black leading-snug text-white sm:text-2xl">
                                Bulk fabrics, materials and the everyday items organizations depend on, sourced and supplied.
                            </p>
                        </div>
                    </div>

                    {{-- Slide 4 --}}
                    <div
                        class="absolute inset-0 opacity-0 transition-opacity duration-700 ease-in-out motion-reduce:transition-none"
                        data-carousel-slide
                        data-slide-index="3"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="4 of 5"
                        aria-hidden="true"
                    >
                        <img
                            src="{{ asset('images/oneyard/home/oy-home-04.webp') }}"
                            alt="Oneyard Outfitters procurement and sourcing"
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 px-5 pb-10 pt-5 sm:px-8 sm:pb-12">
                            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-amber-400 sm:text-xs">
                                Structured Procurement
                            </div>

                            <p class="mt-2 text-lg font-black leading-snug text-white sm:text-2xl">
                                A defined requirement, a clear quotation, fabrics and materials sourced in bulk.
                            </p>
                        </div>
                    </div>

                    {{-- Slide 5 --}}
                    <div
                        class="absolute inset-0 opacity-0 transition-opacity duration-700 ease-in-out motion-reduce:transition-none"
                        data-carousel-slide
                        data-slide-index="4"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="5 of 5"
                        aria-hidden="true"
                    >
                        <img
                            src="{{ asset('images/oneyard/home/oy-home-05.webp') }}"
                            alt="Oneyard Outfitters production, quality control and delivery"
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 px-5 pb-10 pt-5 sm:px-8 sm:pb-12">
                            <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-amber-400 sm:text-xs">
                                Inspected Before Delivery
                            </div>

                            <p class="mt-2 text-lg font-black leading-snug text-white sm:text-2xl">
                                Every order moves through production, quality control and confirmed delivery.
                            </p>
                        </div>
                    </div>

                    {{-- Previous --}}
                    <button
                        type="button"
                        data-carousel-prev
                        aria-label="Previous slide"
                        class="absolute left-3 top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-slate-950/60 text-white opacity-100 backdrop-blur-sm transition hover:bg-slate-950/90 focus:opacity-100 focus:outline-none focus:ring-2 focus:ring-amber-400 sm:left-4 sm:opacity-0 sm:group-hover:opacity-100"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>
                    </button>

                    {{-- Next --}}
                    <button
                        type="button"
                        data-carousel-next
                        aria-label="Next slide"
                        class="absolute right-3 top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-slate-950/60 text-white opacity-100 backdrop-blur-sm transition hover:bg-slate-950/90 focus:opacity-100 focus:outline-none focus:ring-2 focus:ring-amber-400 sm:right-4 sm:opacity-0 sm:group-hover:opacity-100"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
                    </button>

                    {{-- Indicators --}}
                    <div
                        class="absolute bottom-4 right-5 z-10 flex items-center gap-2"
                        aria-label="Carousel navigation"
                    >
                        @foreach(range(0, 4) as $index)
                            <button
                                type="button"
                                data-carousel-dot="{{ $index }}"
                                aria-label="Go to slide {{ $index + 1 }}"
                                aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                class="{{ $index === 0 ? 'w-7 bg-amber-400' : 'w-2.5 bg-white/60' }} relative h-2.5 rounded-full transition-all duration-300 before:absolute before:-inset-2 before:content-[''] hover:bg-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 focus:ring-offset-slate-950"
                            ></button>
                        @endforeach
                    </div>
                </div>

                {{-- Screen-reader status --}}
                <p
                    class="sr-only"
                    data-carousel-status
                    aria-live="polite"
                >
                    Slide 1 of 5
                </p>
            </div>

        </div>
    </div>
</section>


{{-- ================================================================
     INTRODUCTION
     ================================================================ --}}
<section class="bg-white py-14 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="grid items-center gap-8 sm:gap-12 lg:grid-cols-[0.8fr_1.2fr]">

            {{-- OY-HOME-02 --}}
            <div
                class="aspect-[4/3] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-sm sm:rounded-3xl"
                data-image-slot="OY-HOME-02"
            >
                <img
                    src="{{ asset('images/oneyard/home/oy-home-02.webp') }}"
                    alt="Oneyard Outfitters uniforms and clothing"
                    class="h-full w-full object-cover"
                    loading="lazy"
                    decoding="async"
                >
            </div>

            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z"/><path d="M3 7.5V17l9 4 9-4V7.5M12 12v9"/></svg>
                    Our Service
                </div>

                <h2 class="mt-3 max-w-2xl break-words text-2xl font-black tracking-tight text-slate-950 sm:text-4xl">
                    From requirement to completed supply, handled by one team.
                </h2>

                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600 sm:mt-5">
                    Bulk orders go wrong when responsibility is scattered across tailors, fabric sellers, suppliers and endless follow-ups. Oneyard brings it together: we define the requirement, price it, source or produce it, check it and deliver it, with a clear record at every step. That covers finished uniforms and clothing as well as fabrics, materials and supplies in bulk.
                </p>

                <div class="mt-7 grid gap-3 sm:mt-8 sm:grid-cols-2 sm:gap-4">

                    {{-- Featured: bulk fabrics and materials --}}
                    <div class="flex items-start gap-4 rounded-xl border border-cyan-100 bg-cyan-50/60 p-4 sm:col-span-2 sm:p-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700 ring-1 ring-cyan-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><ellipse cx="6" cy="12" rx="2.5" ry="6"/><path d="M6 6h12a2.5 6 0 0 1 0 12H6"/></svg>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="text-sm font-bold text-slate-950">
                                    Bulk Fabrics &amp; Materials
                                </div>
                                <span class="rounded-full bg-cyan-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-cyan-800">Not just uniforms</span>
                            </div>

                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                Fabrics and materials supplied in bulk to your requirement, on their own or together with uniform production.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-4 sm:p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 3 4 6l2 4 2-1v12h8V9l2 1 2-4-4-3c-.5 1.5-2 2.5-4 2.5S8.5 4.5 8 3Z"/></svg>
                        </span>
                        <div class="mt-3 text-sm font-bold text-slate-950">
                            Uniforms &amp; Clothing
                        </div>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Shirts, trousers, pinafores and complete uniform sets, produced to an agreed specification.
                        </p>
                    </div>

                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4 sm:p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg>
                        </span>
                        <div class="mt-3 text-sm font-bold text-slate-950">
                            Institutional Supplies
                        </div>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Everyday school and organizational supplies, sourced and delivered alongside your uniforms.
                        </p>
                    </div>

                    <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-4 sm:p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        </span>
                        <div class="mt-3 text-sm font-bold text-slate-950">
                            Procurement
                        </div>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Sourcing and supplier management for specific requirements, so you never chase a vendor.
                        </p>
                    </div>

                    <div class="rounded-xl border border-violet-100 bg-violet-50/60 p-4 sm:p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 3h7v7M21 3l-9 9"/><path d="M5 7a7 7 0 0 0 0 10l2 2a7 7 0 0 0 10 0"/></svg>
                        </span>
                        <div class="mt-3 text-sm font-bold text-slate-950">
                            Production
                        </div>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            Once you approve the specification and quotation, production runs to exactly what was agreed.
                        </p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>


{{-- ================================================================
     BULK FABRICS AND MATERIALS
     ================================================================ --}}
<section class="bg-slate-100 py-14 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="grid items-center gap-8 sm:gap-12 lg:grid-cols-[0.9fr_1.1fr]">

            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><ellipse cx="6" cy="12" rx="2.5" ry="6"/><path d="M6 6h12a2.5 6 0 0 1 0 12H6"/></svg>
                    Fabrics &amp; Materials
                </div>

                <h2 class="mt-3 break-words text-2xl font-black tracking-tight text-slate-950 sm:text-4xl">
                    Not just finished uniforms. We supply fabrics and materials in bulk, too.
                </h2>

                <p class="mt-4 max-w-xl text-base leading-7 text-slate-600 sm:mt-5">
                    If you need fabric and materials rather than ready-made garments, we handle that as well. Tell us what you need and in what quantity, and we source it, quote it clearly and deliver it, with the same single point of accountability as every other order.
                </p>

                <a
                    href="{{ url('/contact') }}"
                    class="mt-7 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 sm:mt-8 sm:w-auto"
                >
                    Request a Fabric Quote
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>

            <div class="grid gap-3 sm:gap-4">

                <div class="flex items-start gap-4 rounded-2xl border border-cyan-100 bg-white p-4 shadow-sm sm:p-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-100 text-cyan-700 ring-1 ring-cyan-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><ellipse cx="6" cy="12" rx="2.5" ry="6"/><path d="M6 6h12a2.5 6 0 0 1 0 12H6"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-950">Bulk fabrics</h3>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600">
                            Fabric supplied in large quantities, sourced to the type, color and quantity you specify.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4 rounded-2xl border border-indigo-100 bg-white p-4 shadow-sm sm:p-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h12M6 21h12M8 3v18M16 3v18M8 8h8M8 13h8M8 18h8"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-950">Materials for production</h3>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600">
                            The supporting materials an order needs, sourced together so nothing holds up the work.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4 rounded-2xl border border-amber-100 bg-white p-4 shadow-sm sm:p-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16.5l9 5 9-5"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-950">On its own or with uniforms</h3>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600">
                            Order fabrics and materials by themselves, or combine them with uniform production under one quotation.
                        </p>
                    </div>
                </div>

            </div>

        </div>
    </div>
</section>


{{-- ================================================================
     SUPPLY AREAS
     ================================================================ --}}
<section class="bg-white py-14 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="max-w-2xl">
            <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 sm:text-xs">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg>
                Supply Areas
            </div>

            <h2 class="mt-3 break-words text-2xl font-black tracking-tight text-slate-950 sm:text-4xl">
                One relationship. Every supply need.
            </h2>

            <p class="mt-4 text-base leading-7 text-slate-600">
                Consolidate uniforms, fabrics, materials, supplies, sourcing and production under a single supplier with a single point of accountability.
            </p>
        </div>

        <div class="mt-8 grid gap-5 sm:mt-12 sm:gap-6 lg:grid-cols-3">

            {{-- OY-HOME-03 --}}
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div
                    class="aspect-[16/10] bg-slate-100"
                    data-image-slot="OY-HOME-03"
                >
                    <img
                        src="{{ asset('images/oneyard/home/oy-home-03.webp') }}"
                        alt="Oneyard Outfitters institutional supplies"
                        class="h-full w-full object-cover"
                        loading="lazy"
                        decoding="async"
                    >
                </div>

                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg>
                        </span>
                        <h3 class="text-lg font-bold text-slate-950">
                            Institutional Supplies
                        </h3>
                    </div>

                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        School and organizational essentials, supplied to a defined list and quantity.
                    </p>
                </div>
            </article>

            {{-- OY-HOME-04 --}}
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div
                    class="aspect-[16/10] bg-slate-100"
                    data-image-slot="OY-HOME-04"
                >
                    <img
                        src="{{ asset('images/oneyard/home/oy-home-04.webp') }}"
                        alt="Oneyard Outfitters procurement and sourcing"
                        class="h-full w-full object-cover"
                        loading="lazy"
                        decoding="async"
                    >
                </div>

                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        </span>
                        <h3 class="text-lg font-bold text-slate-950">
                            Procurement
                        </h3>
                    </div>

                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        Hand us the list, whether it is fabrics, materials or supplies. We source and coordinate the suppliers, and you receive one clear quotation.
                    </p>
                </div>
            </article>

            {{-- OY-HOME-05 --}}
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div
                    class="aspect-[16/10] bg-slate-100"
                    data-image-slot="OY-HOME-05"
                >
                    <img
                        src="{{ asset('images/oneyard/home/oy-home-05.webp') }}"
                        alt="Oneyard Outfitters production, quality control and delivery"
                        class="h-full w-full object-cover"
                        loading="lazy"
                        decoding="async"
                    >
                </div>

                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 3h7v7M21 3l-9 9"/><path d="M5 7a7 7 0 0 0 0 10l2 2a7 7 0 0 0 10 0"/></svg>
                        </span>
                        <h3 class="text-lg font-bold text-slate-950">
                            Production &amp; Delivery
                        </h3>
                    </div>

                    <p class="mt-3 text-sm leading-6 text-slate-600">
                        Approved orders move through production, quality inspection and delivery, with every stage managed.
                    </p>
                </div>
            </article>

        </div>
    </div>
</section>


{{-- ================================================================
     WHO WE SERVE
     ================================================================ --}}
@php
    // Presentation only: one tinted icon style per audience card, in the same order as the list below.
    $serveStyles = [
        ['card' => 'border-sky-100 bg-sky-50/60',         'tile' => 'bg-sky-100 text-sky-700',         'icon' => '<path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/>'],
        ['card' => 'border-indigo-100 bg-indigo-50/60',   'tile' => 'bg-indigo-100 text-indigo-700',   'icon' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>'],
        ['card' => 'border-emerald-100 bg-emerald-50/60', 'tile' => 'bg-emerald-100 text-emerald-700', 'icon' => '<path d="M3 21h18M6 21V8l6-4 6 4v13M9 12h6M9 16h6"/>'],
        ['card' => 'border-violet-100 bg-violet-50/60',   'tile' => 'bg-violet-100 text-violet-700',   'icon' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/>'],
    ];
@endphp
<section class="bg-slate-100 py-14 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="grid gap-8 sm:gap-12 lg:grid-cols-2">

            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/></svg>
                    Who We Serve
                </div>

                <h2 class="mt-3 break-words text-2xl font-black tracking-tight text-slate-950 sm:text-4xl">
                    Built for the people accountable for getting it right.
                </h2>

                <p class="mt-4 max-w-xl text-base leading-7 text-slate-600 sm:mt-5">
                    Whether you are a school administrator, HR manager or procurement officer, Oneyard takes the follow-ups, the sizing confusion and the vendor coordination off your workload.
                </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 sm:gap-4">

                @foreach([
                    ['Schools', 'Uniforms, fabrics and supplies for primary, secondary, private and government schools, with organized sizing for large student populations.'],
                    ['Businesses', 'Workwear and uniforms for staff and teams, consistent across the whole workforce.'],
                    ['Institutions', 'Structured supply and procurement, including bulk fabrics and materials, for institutions with recurring needs.'],
                    ['Organizations', 'A documented process from first request to final delivery, built for accountability.'],
                ] as [$title, $text])

                    @php $style = $serveStyles[$loop->index % count($serveStyles)]; @endphp

                    <div class="rounded-xl border p-4 sm:p-6 {{ $style['card'] }}">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $style['tile'] }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $style['icon'] !!}</svg>
                        </span>

                        <h3 class="mt-3 font-bold text-slate-950">
                            {{ $title }}
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            {{ $text }}
                        </p>
                    </div>

                @endforeach

            </div>

        </div>
    </div>
</section>


{{-- ================================================================
     PROCESS PREVIEW
     ================================================================ --}}
<section class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 py-14 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="grid items-center gap-8 sm:gap-12 lg:grid-cols-2">

            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-400 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                    How It Works
                </div>

                <h2 class="mt-3 break-words text-2xl font-black tracking-tight text-white sm:text-4xl">
                    Six defined steps from request to delivery.
                </h2>

                <p class="mt-4 max-w-xl text-base leading-7 text-slate-300 sm:mt-5">
                    Whether it is uniforms, fabrics or supplies, every order follows the same documented path, so you always know what was agreed, what is in production and what happens next.
                </p>

                <a
                    href="{{ url('/how-it-works') }}"
                    class="mt-7 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-950 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-slate-950 sm:mt-8"
                >
                    See the Full Process
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>

            <ol class="space-y-2.5 sm:space-y-3">
                @foreach([
                    ['01', 'Share your requirement'],
                    ['02', 'We define the specification'],
                    ['03', 'Review and approve your quote'],
                    ['04', 'We source and produce'],
                    ['05', 'Quality inspection'],
                    ['06', 'Delivery and confirmation'],
                ] as [$number, $label])

                    <li class="flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 px-4 py-3.5 sm:px-5 sm:py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500 text-xs font-black text-slate-950">
                            {{ $number }}
                        </span>

                        <span class="min-w-0 text-sm font-semibold text-white">
                            {{ $label }}
                        </span>
                    </li>

                @endforeach
            </ol>

        </div>
    </div>
</section>


{{-- ================================================================
    TESTIMONIALS
================================================================ --}}
@php
    // REPLACE every placeholder below with real client details and real words.
    $testimonials = [
        [
            'name'  => 'Mrs. Amaka Nwosu',
            'role'  => 'Proprietress, ***eld Academy, Port Harcourt, Rivers State',
            'photo' => null, // later: 'images/testimonials/client-1.jpg'
            'quote' => 'Preparing for a new school term requires proper planning, especially when it comes to uniforms and essential supplies. Oneyard Outfitters offers a practical approach to coordinating these needs, helping schools plan their requirements more effectively. I would recommend considering them as a school supply partner.',
        ],
        [
            'name'  => 'Mr. Tunde Adebayo',
            'role'  => 'Principal, ***ights School, Lagos State',
            'photo' => null, // later: 'images/testimonials/client-2.jpg'
            'quote' => 'A school\'s uniform contributes to its identity and the way students present themselves. Having a supplier that understands uniform specifications and the importance of organised delivery can make procurement easier. Oneyard Outfitters is worth considering for schools looking for uniforms and other school essentials.',
        ],
        [
            'name'  => 'Mrs. Chinyere Okeke',
            'role'  => 'Bursar and Head of Administration, ***eld International School, Enugu State',
            'photo' => null, // later: 'images/testimonials/client-3.jpg'
            'quote' => 'Good procurement begins with clear specifications, careful budgeting and reliable coordination. Oneyard Outfitters\' focus on uniforms and wider school essentials makes it a brand schools can explore when looking for a more organised way to manage their supply needs.',
        ],
    ];
@endphp

{{-- Testimonial carousel: styled with Tailwind utilities; the script below relies only on the data-testi-* attributes. --}}
<section class="border-y border-slate-200 bg-slate-50" data-testimonials aria-roledescription="carousel" aria-label="Client testimonials">
    <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 sm:py-16">

        <div class="text-center">
            <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 sm:text-xs">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12Z"/></svg>
                In their words
            </div>
            <h2 class="mt-3 break-words text-2xl font-black tracking-tight text-slate-950 sm:text-4xl">Organizations that needed it done right</h2>
        </div>

        <div class="relative mt-8 overflow-hidden rounded-2xl">
            <div class="flex transition-transform duration-[650ms] ease-[cubic-bezier(0.22,0.61,0.36,1)] will-change-transform motion-reduce:transition-none" data-testi-track>
                @foreach ($testimonials as $idx => $t)
                    <figure class="m-0 box-border w-full min-w-full shrink-0 grow-0 basis-full p-1" role="group" aria-roledescription="slide" aria-label="{{ $idx + 1 }} of {{ count($testimonials) }}" data-testi-slide>
                        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-7 text-center shadow-sm sm:px-12 sm:py-10">
                            <div class="relative mx-auto h-[4.75rem] w-[4.75rem]">
                                @if (!empty($t['photo']))
                                    <img src="{{ asset($t['photo']) }}" alt="{{ $t['name'] }}" loading="lazy"
                                         class="h-full w-full rounded-full border-[3px] border-white object-cover ring-2 ring-amber-500"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div class="hidden h-full w-full items-center justify-center rounded-full border-[3px] border-white bg-indigo-50 text-indigo-800 ring-2 ring-amber-500" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" width="38" height="38" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg></div>
                                @else
                                    <div class="flex h-full w-full items-center justify-center rounded-full border-[3px] border-white bg-indigo-50 text-indigo-800 ring-2 ring-amber-500" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" width="38" height="38" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg></div>
                                @endif
                            </div>
                            <div class="mt-4 font-serif text-5xl leading-none text-amber-500" aria-hidden="true">&ldquo;</div>
                            <blockquote class="mx-auto mt-1 max-w-2xl text-base leading-7 text-slate-800 sm:text-[1.05rem]">{{ $t['quote'] }}</blockquote>
                            <figcaption>
                                <div class="mt-5 font-bold text-slate-950">{{ $t['name'] }}</div>
                                <div class="mt-0.5 text-sm text-slate-500 [overflow-wrap:anywhere]">{{ $t['role'] }}</div>
                            </figcaption>
                        </div>
                    </figure>
                @endforeach
            </div>
        </div>

        <div class="mt-5 flex items-center justify-center gap-4">
            <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 bg-white text-slate-950 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500" data-testi-prev aria-label="Previous testimonial">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <div class="flex gap-2" data-testi-dots>
                @foreach ($testimonials as $idx => $t)
                    <button type="button" class="relative h-2.5 w-2.5 rounded-full border-0 bg-slate-300 p-0 transition before:absolute before:-inset-2 before:content-[''] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 [&[aria-current=true]]:scale-125 [&[aria-current=true]]:bg-amber-500" data-testi-dot="{{ $idx }}" aria-label="Show testimonial {{ $idx + 1 }}" @if ($idx === 0) aria-current="true" @endif></button>
                @endforeach
            </div>
            <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full border border-slate-300 bg-white text-slate-950 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500" data-testi-next aria-label="Next testimonial">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>

    </div>
</section>

<script>
(function () {
    var root = document.querySelector('[data-testimonials]');
    if (!root) return;
    var track = root.querySelector('[data-testi-track]');
    var slides = [].slice.call(track.querySelectorAll('[data-testi-slide]'));
    var dots = [].slice.call(root.querySelectorAll('[data-testi-dot]'));
    var n = slides.length;
    if (n < 2) return;

    // Clone the first slide at the end so the loop runs forward with no rewind.
    var clone = slides[0].cloneNode(true);
    clone.setAttribute('aria-hidden', 'true');
    clone.removeAttribute('data-testi-slide');
    track.appendChild(clone);

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var i = 0, busy = false, timer = null, DELAY = 6500, SLIDE_MS = reduce ? 0 : 650;

    function paint() {
        var active = i % n;
        dots.forEach(function (d, k) {
            if (k === active) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
        });
    }
    function set(x, animate) {
        track.style.transition = animate ? '' : 'none';
        track.style.transform = 'translateX(' + (-x * 100) + '%)';
        i = x; paint();
    }
    function next() {
        if (busy) return;
        busy = true;
        set(i + 1, true);
        setTimeout(function () {
            if (i === n) { set(0, false); void track.offsetWidth; }
            busy = false;
        }, SLIDE_MS + 30);
    }
    function prev() {
        if (busy) return;
        busy = true;
        if (i === 0) { set(n, false); void track.offsetWidth; }
        set(i - 1, true);
        setTimeout(function () { busy = false; }, SLIDE_MS + 30);
    }
    function goTo(k) {
        if (busy || k === i % n) return;
        busy = true;
        set(k, true);
        setTimeout(function () { busy = false; }, SLIDE_MS + 30);
    }
    function start() { if (reduce || timer) return; timer = setInterval(next, DELAY); }
    function stop() { clearInterval(timer); timer = null; }

    root.querySelector('[data-testi-next]').addEventListener('click', function () { stop(); next(); start(); });
    root.querySelector('[data-testi-prev]').addEventListener('click', function () { stop(); prev(); start(); });
    dots.forEach(function (d) {
        d.addEventListener('click', function () { stop(); goTo(parseInt(d.getAttribute('data-testi-dot'), 10)); start(); });
    });

    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', start);
    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });

    var x0 = null;
    track.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; stop(); }, { passive: true });
    track.addEventListener('touchend', function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); }
        x0 = null; start();
    }, { passive: true });

    paint(); start();
})();
</script>


{{-- ================================================================
     CLOSING
     ================================================================ --}}
<section class="bg-white py-14 sm:py-20 lg:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div class="grid items-center gap-8 overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50 via-white to-indigo-50 p-4 shadow-sm sm:gap-10 sm:rounded-3xl sm:p-8 lg:grid-cols-[0.8fr_1.2fr] lg:p-10">

            {{-- OY-HOME-06 --}}
            <div
                class="aspect-[4/3] overflow-hidden rounded-xl bg-slate-200 sm:rounded-2xl"
                data-image-slot="OY-HOME-06"
            >
                <img
                    src="{{ asset('images/oneyard/home/oy-home-06.webp') }}"
                    alt="Oneyard Outfitters brand"
                    class="h-full w-full object-cover"
                    loading="lazy"
                    decoding="async"
                >
            </div>

            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-amber-700 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6"/></svg>
                    Ready When You Are
                </div>

                <h2 class="mt-3 break-words text-2xl font-black tracking-tight text-slate-950 sm:text-4xl">
                    Tell us what you need. Receive a clear quotation.
                </h2>

                <p class="mt-4 max-w-xl text-base leading-7 text-slate-600 sm:mt-5">
                    Share your requirement, an approximate headcount, the fabrics and quantities you need, or simply the list you are working from. Our team will respond with a defined plan and a quotation you can review and approve.
                </p>

                <a
                    href="{{ url('/contact') }}"
                    class="mt-7 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 sm:mt-8 sm:w-auto"
                >
                    Request a Quote
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>

        </div>

    </div>
</section>


@endsection