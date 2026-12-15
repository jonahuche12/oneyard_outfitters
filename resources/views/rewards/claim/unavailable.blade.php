@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-3 py-6 sm:px-6 sm:py-10">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Temporarily unavailable hero --}}
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-8 text-center text-white sm:px-6 sm:py-10">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-400/15 text-amber-300 ring-1 ring-amber-300/30">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z"/></svg>
                </span>
                <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 px-2.5 py-1 text-[10px] font-bold text-amber-300 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Temporary
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Rewards are temporarily unavailable</h1>
            </div>

            {{-- Explanation and reassurance --}}
            <div class="space-y-3 p-3 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <p class="min-w-0 text-left text-sm leading-6 text-amber-900">
                        We cannot process rewards right now. Please try again a little later.
                    </p>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <p class="min-w-0 text-left text-sm font-semibold leading-6 text-emerald-900">
                        Opening this page does not use up your link.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection