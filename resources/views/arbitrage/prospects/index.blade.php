@extends('layouts.app')

@section('title', 'Arbitrage interest requests')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and search --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 px-2.5 py-1 text-xs font-bold text-amber-300">
                <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                {{ $pending->count() }} waiting
            </span>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Arbitrage interest requests</h1>
            <p class="mt-1 max-w-2xl text-xs text-slate-300 sm:text-sm">People who asked to join the arbitrage network from the public page. Convert creates their partner account and sends a password invitation.</p>
        </div>

        <form method="GET" action="{{ route('arbitrage.prospects.index') }}" class="flex flex-col gap-2 bg-slate-50 p-3 sm:flex-row sm:p-4">
            @if ($filter !== 'all')
                <input type="hidden" name="status" value="{{ $filter }}">
            @endif
            <label for="prospect-search" class="sr-only">Search requests</label>
            <div class="relative min-w-0 flex-1">
                <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                <input id="prospect-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search by name, email or WhatsApp" class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-base text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 sm:text-sm">
            </div>
            <button type="submit" class="oy-btn oy-btn-primary min-h-10 justify-center">Search</button>
            @if ($search !== '')
                <a href="{{ route('arbitrage.prospects.index', $filter !== 'all' ? ['status' => $filter] : []) }}" class="oy-btn min-h-10 justify-center">Clear</a>
            @endif
        </form>
    </section>

    {{-- Feedback --}}
    @if (session('success'))
        <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</p>
    @endif

    {{-- Pending requests --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-slate-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M19 8v6M16 11h6"/></svg>
            </span>
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Waiting for a decision ({{ $pending->count() }})</h2>
        </div>

        @forelse ($pending as $p)
            <article class="border-b border-slate-100 last:border-b-0">
                <div class="flex flex-col gap-3 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <p class="break-words text-sm font-bold text-slate-900 sm:text-base">{{ $p->full_name }}</p>
                        <div class="mt-1 flex flex-col gap-1 text-sm text-slate-600 sm:flex-row sm:flex-wrap sm:gap-x-4">
                            <span class="inline-flex min-w-0 items-center gap-1.5">
                                <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                <span class="break-all">{{ $p->email }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.5 8.5 0 0 1-12.5 7.5L3 21l2-5.5A8.5 8.5 0 1 1 21 11.5Z"/></svg>
                                {{ $p->whatsapp }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Received {{ $p->created_at->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i A') }}</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row lg:shrink-0">
                        <form method="POST" action="{{ route('arbitrage.prospects.convert', $p) }}" data-submit-spinner data-loading-text="Creating…">
                            @csrf
                            <button type="submit" class="oy-btn oy-btn-primary min-h-10 w-full justify-center" data-loading-text="Creating…">Create arbitrage account</button>
                        </form>
                        <button type="button" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-4 text-sm font-semibold text-rose-800 transition hover:bg-rose-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500" data-open-dialog="reject-prospect-{{ $p->id }}">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18"/></svg>
                            Reject
                        </button>
                    </div>
                </div>

                <dialog id="reject-prospect-{{ $p->id }}" aria-labelledby="reject-title-{{ $p->id }}" class="m-auto w-[calc(100%-1.5rem)] max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                    <form method="POST" action="{{ route('arbitrage.prospects.reject', $p) }}" data-submit-spinner data-loading-text="Rejecting…" class="space-y-4 p-4 sm:p-6">
                        @csrf
                        <h3 id="reject-title-{{ $p->id }}" class="break-words text-lg font-bold text-slate-900">Reject {{ $p->full_name }}</h3>
                        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">Their email and WhatsApp number stay blocked from being used again.</p>
                        <div>
                            <label class="block text-sm font-semibold text-slate-800" for="reason-{{ $p->id }}">Reason (10 to 500 characters)</label>
                            <textarea id="reason-{{ $p->id }}" name="reason" rows="3" required minlength="10" maxlength="500" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-base text-slate-900 shadow-sm focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500 sm:text-sm"></textarea>
                        </div>
                        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                            <button type="button" class="oy-btn min-h-10 justify-center" data-close-dialog>Cancel</button>
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white transition hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2" data-loading-text="Rejecting…">Reject request</button>
                        </div>
                    </form>
                </dialog>
            </article>
        @empty
            <div class="m-4 rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center sm:m-6">
                <p class="text-sm font-bold text-slate-700">No requests are waiting.</p>
            </div>
        @endforelse
    </section>

    {{-- Decided requests --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @php
            $tabs = ['all' => 'All', 'converted' => 'Converted', 'rejected' => 'Rejected'];
        @endphp
        <div class="flex flex-col gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Decided requests <span class="font-normal text-slate-500">({{ $decided->total() }})</span></h2>
            <nav class="flex flex-wrap gap-1.5 text-xs font-semibold" aria-label="Filter decided requests">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('arbitrage.prospects.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search !== '' ? $search : null])) }}"
                       class="inline-flex min-h-10 items-center rounded-lg px-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 {{ $filter === $key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                       @if ($filter === $key) aria-current="page" @endif>{{ $label }}@if ($key !== 'all') ({{ (int) ($counts[$key] ?? 0) }})@endif</a>
                @endforeach
            </nav>
        </div>

        @forelse ($decided as $p)
            <article class="grid gap-2 border-b border-slate-100 px-4 py-4 text-sm last:border-b-0 hover:bg-slate-50/70 sm:px-6 md:grid-cols-[minmax(0,2fr)_7rem_minmax(0,1.5fr)] md:items-start md:gap-4">
                <div class="min-w-0">
                    <p class="break-words font-bold text-slate-900">{{ $p->full_name }}</p>
                    <p class="break-words text-slate-600">{{ $p->email }} &middot; {{ $p->whatsapp }}</p>
                </div>
                <div>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $p->status === 'converted' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($p->status) }}</span>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-slate-500">By {{ $p->reviewer?->name ?? 'unknown' }}{{ $p->reviewed_at ? ', '.$p->reviewed_at->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i A') : '' }}</p>
                    @if ($p->status === 'rejected' && $p->reject_reason)
                        <p class="mt-1.5 break-words rounded-lg bg-rose-50/70 px-2.5 py-2 text-xs text-slate-700">Reason: {{ $p->reject_reason }}</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="m-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center sm:m-6">
                <p class="text-sm text-slate-600">{{ ($search !== '' || $filter !== 'all') ? 'No decided requests match.' : 'Nothing decided yet.' }}</p>
            </div>
        @endforelse

        @if ($decided->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $decided->links() }}</div>
        @endif
    </section>
</div>
@endsection