@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-3 py-6 sm:px-6 sm:py-10">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Invalid link hero --}}
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-8 text-center text-white sm:px-6 sm:py-10">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-400/15 text-rose-300 ring-1 ring-rose-300/30">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/><path d="M3 3l18 18"/></svg>
                </span>
                <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-rose-400/15 px-2.5 py-1 text-[10px] font-bold text-rose-300 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/></svg>
                    Link unavailable
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">This link is not valid</h1>
            </div>

            {{-- Explanation and help --}}
            <div class="p-3 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <p class="min-w-0 text-left text-sm leading-6 text-amber-900">
                        It may already have been used or may have expired. Please contact Oneyard Outfitters if you need help.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection