@extends('layouts.app')

@section('title', 'Stock audits')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Stock audits
                </span>
                <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[11px] font-bold text-cyan-300 sm:text-xs">All stores</span>
            </div>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Stock audits</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                Audit status across all active stores. Counts only: expected quantities stay hidden until a count is recorded.
            </p>
        </div>
    </section>

    {{-- Stores --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Stores</h2>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $rows->count() }}</span>
        </div>

        @if($rows->isEmpty())
            <div class="p-3 sm:p-5">
                <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700">No active stores.</p>
                </div>
            </div>
        @else
            <div class="p-3 sm:p-5">
                {{-- Mobile cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($rows as $row)
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-bold text-slate-900">{{ $row['store']->name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $row['store']->code }}</p>
                                </div>
                                <span class="shrink-0 text-right text-[11px] font-semibold text-slate-500">
                                    Last audit<br>
                                    <span class="text-xs font-bold text-slate-800">{{ $row['last_audit'] ? \Carbon\Carbon::parse($row['last_audit'])->format('j M Y') : 'Never' }}</span>
                                </span>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <div class="rounded-lg border p-2.5 {{ $row['due'] > 0 ? 'border-amber-100 bg-amber-50/70' : 'border-slate-200 bg-slate-50/70' }}">
                                    <p class="text-[11px] font-bold uppercase tracking-wide {{ $row['due'] > 0 ? 'text-amber-700' : 'text-slate-600' }}">Due now</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums {{ $row['due'] > 0 ? 'text-amber-900' : 'text-slate-800' }}">{{ $row['due'] }}</p>
                                </div>
                                <div class="rounded-lg border p-2.5 {{ $row['overdue'] > 0 ? 'border-rose-100 bg-rose-50/70' : 'border-slate-200 bg-slate-50/70' }}">
                                    <p class="text-[11px] font-bold uppercase tracking-wide {{ $row['overdue'] > 0 ? 'text-rose-700' : 'text-slate-600' }}">Overdue</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums {{ $row['overdue'] > 0 ? 'text-rose-900' : 'text-slate-800' }}">{{ $row['overdue'] }}</p>
                                </div>
                                <div class="rounded-lg border p-2.5 {{ $row['awaiting_reaudit'] > 0 ? 'border-rose-100 bg-rose-50/70' : 'border-slate-200 bg-slate-50/70' }}">
                                    <p class="text-[11px] font-bold uppercase tracking-wide {{ $row['awaiting_reaudit'] > 0 ? 'text-rose-700' : 'text-slate-600' }}">Failed, re-audit due</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums {{ $row['awaiting_reaudit'] > 0 ? 'text-rose-900' : 'text-slate-800' }}">{{ $row['awaiting_reaudit'] }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Passed (30 days)</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-emerald-900">{{ $row['passed'] }}</p>
                                </div>
                                <div class="col-span-2 rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Failed (30 days)</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-slate-800">{{ $row['failed'] }}</p>
                                </div>
                            </div>

                            <div class="mt-3 border-t border-slate-100 pt-3">
                                <a href="{{ route('stores.audits.index', $row['store']) }}" class="oy-btn oy-btn-primary min-h-10 w-full justify-center gap-2">
                                    Open
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Store</th>
                                <th scope="col" class="px-4 py-3 text-right">Due now</th>
                                <th scope="col" class="px-4 py-3 text-right">Overdue</th>
                                <th scope="col" class="px-4 py-3 text-right">Failed, re-audit due</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Passed (30 days)</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Failed (30 days)</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Last audit</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Open</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($rows as $row)
                                <tr class="align-top transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $row['store']->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $row['store']->code }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $row['due'] > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $row['due'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $row['overdue'] > 0 ? 'text-rose-700' : 'text-slate-700' }}">{{ $row['overdue'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $row['awaiting_reaudit'] > 0 ? 'text-rose-700' : 'text-slate-700' }}">{{ $row['awaiting_reaudit'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-emerald-700">{{ $row['passed'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $row['failed'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                        {{ $row['last_audit'] ? \Carbon\Carbon::parse($row['last_audit'])->format('j M Y') : 'Never' }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('stores.audits.index', $row['store']) }}" class="oy-btn oy-btn-primary min-h-10 gap-2">
                                            Open
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</div>
@endsection