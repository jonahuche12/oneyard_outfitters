@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex items-start gap-3 sm:gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-cyan-300">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">KYC reviews</h1>
                    <p class="mt-1 text-xs text-slate-300 sm:text-sm">Identity details waiting for review. Numbers and documents are opened one at a time and every view is logged.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Waiting --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <h2 class="text-base font-bold text-slate-900 sm:text-lg">Waiting ({{ $pending->count() }})</h2>
            </div>
            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">Awaiting review</span>
        </div>
        <div class="space-y-2.5 p-3 sm:p-5">
            @forelse ($pending as $row)
                <a href="{{ route('arbitrage.kyc.show', $row) }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-indigo-300 hover:bg-indigo-50/40 focus:outline-none focus:ring-2 focus:ring-indigo-500 sm:p-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ mb_strtoupper(mb_substr($row->legal_name, 0, 1)) }}</span>
                    <span class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <span class="min-w-0 break-words text-sm font-bold text-slate-900">{{ $row->legal_name }}</span>
                        <span class="text-xs text-slate-600 tabular-nums">BVN ending {{ $row->bvn_last_four }} · NIN ending {{ $row->nin_last_four }}</span>
                        <span class="inline-flex items-center gap-1 text-xs text-slate-500"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ $row->submitted_at->diffForHumans() }}</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">Nothing is waiting.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Recent decisions --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg></span>
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Recent decisions</h2>
        </div>
        <div class="space-y-2.5 p-3 sm:p-5">
            @forelse ($decided as $row)
                <a href="{{ route('arbitrage.kyc.show', $row) }}" class="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-indigo-300 hover:bg-indigo-50/40 focus:outline-none focus:ring-2 focus:ring-indigo-500 sm:p-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-600">{{ mb_strtoupper(mb_substr($row->legal_name, 0, 1)) }}</span>
                    <span class="flex min-w-0 flex-1 flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <span class="min-w-0 break-words text-sm font-bold text-slate-900">{{ $row->legal_name }}</span>
                        <span class="inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $row->status === 'approved' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200' }}">{{ ucfirst($row->status) }}</span>
                        <span class="text-xs text-slate-500">{{ $row->reviewer?->name }} · {{ $row->reviewed_at?->diffForHumans() }}</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:text-indigo-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No decisions yet.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection