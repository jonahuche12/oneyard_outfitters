@extends('layouts.app')

@section('title', 'Stock audits')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Stock audits</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                Audit status across all active stores. Counts only: expected quantities stay hidden until a count is recorded.
            </p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Stores</h2>
        </div>

        @if($rows->isEmpty())
            <p class="px-4 py-8 text-center text-sm font-semibold text-slate-600">No active stores.</p>
        @else
            <div class="overflow-x-auto">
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
                            <tr class="align-top">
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
                                    <a href="{{ route('stores.audits.index', $row['store']) }}" class="oy-btn oy-btn-secondary min-h-10">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
