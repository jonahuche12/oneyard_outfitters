@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

        {{-- Page hero --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
                <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                    Back to Stores
                </a>

                <div class="mt-3 flex items-start gap-3 sm:mt-4 sm:gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-cyan-300 sm:h-12 sm:w-12">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M12 8v4M10 10h4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Add Store</h1>
                        <p class="mt-1 text-xs text-slate-400 sm:text-sm">Create a store. Staff are assigned once it exists.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Store form --}}
        <form
            method="POST"
            action="{{ route('stores.store') }}"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >
            @csrf

            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900 sm:text-lg">Store details</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Identity and contact information</p>
                </div>
            </div>

            <div class="p-4 sm:p-6">
                @include('stores.partials.form', ['warehouseExists' => $warehouseExists])
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:gap-3 sm:px-6">
                <a href="{{ route('stores.index') }}" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</a>
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Create Store</button>
            </div>
        </form>
    </div>
@endsection