@extends('layouts.app')

@section('title', 'Edit Lead')

@section('content')
<div class="mx-auto max-w-4xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('leads.show', $lead) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to Lead
            </a>

            <div class="mt-3 sm:mt-4">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                    Lead #{{ $lead->id }}
                </span>
                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Edit Lead</h1>
                <p class="mt-1 break-words text-xs text-slate-300 sm:text-sm">{{ $lead->name }}</p>
            </div>
        </div>
    </section>

    {{-- Form --}}
    <form method="POST" action="{{ route('leads.update', $lead) }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold text-slate-900">Lead details</h2>
                <p class="mt-0.5 text-xs text-slate-500">Update contact, classification and notes for this lead.</p>
            </div>
        </div>

        <div class="p-4 sm:p-6">
            @include('leads._form')
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="text-xs text-slate-500">
                Required fields are marked with <span class="text-red-500">*</span>
            </p>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:gap-3">
                <a href="{{ route('leads.show', $lead) }}"
                   class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 sm:w-auto">
                    Cancel
                </a>

                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                    Save Changes
                </button>
            </div>
        </div>
    </form>
</div>
@endsection