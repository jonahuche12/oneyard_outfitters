@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $tabs = ['action' => 'Needs action', 'outstanding' => 'Owed to us', 'dispatched' => 'Dispatched', 'all' => 'All'];

    // Status pill tones (Design Standard v1).
    $statusStyle = [
        'submitted'       => 'bg-amber-50 text-amber-700 ring-amber-200',
        'approved'        => 'bg-blue-50 text-blue-700 ring-blue-200',
        'dispatched'      => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rejected'        => 'bg-red-50 text-red-700 ring-red-200',
        'cancelled'       => 'bg-slate-100 text-slate-700 ring-slate-200',
        'expired'         => 'bg-slate-100 text-slate-700 ring-slate-200',
        'settled'         => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'awaiting_person' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
    $statusDefault = 'bg-slate-100 text-slate-700 ring-slate-200';

    // Shared input styling.
    $inputBase = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-1';
    $inputOk   = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fileInput = 'mt-1.5 block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:cursor-pointer file:rounded-l-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and tabs --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Credit approvals
                </span>
                @if(($counts['action'] ?? 0) > 0)
                    <span class="rounded-full bg-amber-400/15 px-2.5 py-1 text-[11px] font-bold text-amber-300 sm:text-xs">{{ $counts['action'] }} need action</span>
                @endif
            </div>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Store credit approvals</h1>
            <p class="mt-1 text-xs text-slate-400 sm:text-sm">Approve offers people have confirmed, send the money, then record the dispatch with proof.</p>
        </div>
        <nav class="flex gap-1.5 overflow-x-auto border-t border-slate-100 bg-slate-50 px-3 py-2.5 sm:px-4" aria-label="Offer tabs">
            @foreach($tabs as $key => $label)
                <a href="{{ route('store-credit.manage.index', ['tab' => $key]) }}"
                   @if($tab === $key) aria-current="page" @endif
                   class="inline-flex min-h-10 shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-indigo-300 {{ $tab === $key ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    @if($tab === 'outstanding')
        @php $totals = $register['totals']; @endphp

        {{-- Key figures --}}
        <section aria-label="Credit register figures" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <article class="col-span-2 min-w-0 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4 lg:col-span-1">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Owed to us</p>
                        <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-indigo-950 sm:text-2xl">{{ $naira($totals['outstanding']) }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><path d="M16 14.5h.01"/></svg>
                    </span>
                </div>
            </article>

            <article class="col-span-2 min-w-0 rounded-xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-3 shadow-sm sm:p-4 lg:col-span-1">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Overdue</p>
                        <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-rose-950 sm:text-2xl">{{ $naira($totals['overdue_amount']) }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-xs text-rose-700">{{ $totals['overdue_offers'] }} {{ \Illuminate\Support\Str::plural('offer', $totals['overdue_offers']) }}</p>
            </article>

            <article class="min-w-0 rounded-xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-3 shadow-sm sm:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-violet-700">People</p>
                        <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-violet-950 sm:text-2xl">{{ $totals['people'] }}</p>
                    </div>
                    <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700 sm:flex">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/></svg>
                    </span>
                </div>
            </article>

            <article class="min-w-0 rounded-xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-3 shadow-sm sm:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Open offers</p>
                        <p class="mt-2 break-words text-xl font-bold tabular-nums tracking-tight text-blue-950 sm:text-2xl">{{ $totals['offers'] }}</p>
                    </div>
                    <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700 sm:flex">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                    </span>
                </div>
            </article>
        </section>

        {{-- Register --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4Z"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Who owes the stores</h2>
            </div>

            <form method="GET" action="{{ route('store-credit.manage.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 sm:gap-4 sm:px-6 lg:grid-cols-4">
                <input type="hidden" name="tab" value="outstanding">
                <div class="min-w-0">
                    <label for="reg-q" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Name or phone</label>
                    <input id="reg-q" name="q" type="text" value="{{ $filters['q'] }}" class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">
                </div>
                <div class="min-w-0">
                    <label for="reg-store" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Store</label>
                    <select id="reg-store" name="store_id" class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">
                        <option value="">All stores</option>
                        @foreach($stores as $s)
                            <option value="{{ $s->id }}" @selected((string) $filters['store_id'] === (string) $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex min-h-10 items-center gap-2.5 self-end rounded-lg border border-rose-100 bg-rose-50/60 px-3 py-2 text-sm font-semibold text-rose-800">
                    <input type="checkbox" name="overdue" value="1" @checked($filters['overdue_only']) class="h-5 w-5 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    Overdue only
                </label>
                <div class="flex flex-col gap-2 self-end sm:flex-row">
                    <button type="submit" class="oy-btn oy-btn-primary min-h-10 w-full justify-center sm:w-auto">Filter</button>
                    <a href="{{ route('store-credit.manage.index', ['tab' => 'outstanding']) }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">Clear</a>
                </div>
            </form>

            @if($register['rows']->isEmpty())
                <div class="p-3 sm:p-5">
                    <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-8 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                        </span>
                        <p class="text-sm font-bold text-slate-700">Nobody owes the stores any cash credit right now.</p>
                    </div>
                </div>
            @else
                <div class="p-3 sm:p-5">
                    {{-- Mobile cards --}}
                    <div class="space-y-3 md:hidden">
                        @foreach($register['rows'] as $row)
                            @php $o = $row['offer']; @endphp
                            <article class="overflow-hidden rounded-xl border bg-white p-3 shadow-sm {{ $row['overdue'] ? 'border-rose-200' : 'border-slate-200' }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('store-credit.manage.show', $o) }}" class="break-words text-sm font-bold text-indigo-700 hover:underline">{{ $o->person_name }}</a>
                                        <p class="mt-0.5 break-words text-xs text-slate-500">{{ $o->person_phone }}</p>
                                    </div>
                                    <span class="max-w-[45%] shrink-0 break-words rounded-full bg-cyan-50 px-2.5 py-1 text-right text-xs font-semibold text-cyan-700 ring-1 ring-inset ring-cyan-200">{{ $row['store_name'] }}</span>
                                </div>

                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">To repay</p>
                                        <p class="mt-1 break-words text-sm font-bold tabular-nums text-indigo-900">{{ $naira($o->repayable_amount) }}</p>
                                    </div>
                                    <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Repaid</p>
                                        <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-900">{{ $naira($row['repaid']) }}</p>
                                    </div>
                                    <div class="rounded-lg border border-amber-100 bg-amber-50/70 p-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Outstanding</p>
                                        <p class="mt-1 break-words text-sm font-bold tabular-nums text-amber-900">{{ $naira($row['outstanding']) }}</p>
                                    </div>
                                    <div class="rounded-lg border p-2.5 {{ $row['overdue'] ? 'border-rose-100 bg-rose-50/70' : 'border-blue-100 bg-blue-50/70' }}">
                                        <p class="text-[11px] font-bold uppercase tracking-wide {{ $row['overdue'] ? 'text-rose-700' : 'text-blue-700' }}">Repay by</p>
                                        <p class="mt-1 text-sm font-bold {{ $row['overdue'] ? 'text-rose-900' : 'text-blue-900' }}">{{ $o->due_date->format('j M Y') }}</p>
                                        @if($row['overdue'])
                                            <p class="mt-0.5 text-[11px] font-semibold text-rose-700">{{ $row['days_overdue'] }} {{ \Illuminate\Support\Str::plural('day', $row['days_overdue']) }} overdue</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row">
                                    <a href="{{ route('store-credit.manage.show', $o) }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center">Ledger</a>
                                    @can('viewStore', [\App\Models\StoreCreditOffer::class, $o->store])
                                        <a href="{{ route('stores.credit.index', $o->store_id) }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center">Store page</a>
                                    @endcan
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Tablet and desktop table --}}
                    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Person</th>
                                    <th scope="col" class="px-4 py-3">Store</th>
                                    <th scope="col" class="px-4 py-3 text-right text-indigo-700">To repay</th>
                                    <th scope="col" class="px-4 py-3 text-right text-emerald-700">Repaid</th>
                                    <th scope="col" class="px-4 py-3 text-right text-amber-700">Outstanding</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">Repay by</th>
                                    <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($register['rows'] as $row)
                                    @php $o = $row['offer']; @endphp
                                    <tr class="align-top transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3">
                                            <a href="{{ route('store-credit.manage.show', $o) }}" class="font-semibold text-indigo-700 hover:underline">{{ $o->person_name }}</a>
                                            <p class="text-xs text-slate-500">{{ $o->person_phone }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-800">{{ $row['store_name'] }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-indigo-800">{{ $naira($o->repayable_amount) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-emerald-800">{{ $naira($row['repaid']) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-amber-800">{{ $naira($row['outstanding']) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-800">
                                            {{ $o->due_date->format('j M Y') }}
                                            @if($row['overdue'])
                                                <p class="text-xs font-semibold text-red-700">{{ $row['days_overdue'] }} {{ \Illuminate\Support\Str::plural('day', $row['days_overdue']) }} overdue</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap justify-end gap-2">
                                                <a href="{{ route('store-credit.manage.show', $o) }}" class="oy-btn oy-btn-secondary">Ledger</a>
                                                @can('viewStore', [\App\Models\StoreCreditOffer::class, $o->store])
                                                    <a href="{{ route('stores.credit.index', $o->store_id) }}" class="oy-btn oy-btn-secondary">Store page</a>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-start gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 text-xs leading-5 text-slate-600 sm:px-6">
                    <span class="mt-0.5 shrink-0 text-slate-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg>
                    </span>
                    <p>Repayments are recorded by the store's coordinator or assistant on the store's credit page, so the store's cash and bank balance stay correct.</p>
                </div>
            @endif
        </section>
    @else
        {{-- Offers --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">{{ $tabs[$tab] ?? 'Offers' }}</h2>
            </div>

            @if($offers->isEmpty())
                <div class="p-3 sm:p-5">
                    <div class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h5l1 3h6l1-3h5"/><path d="M5 5h14l2 8v6H3v-6l2-8Z"/></svg>
                        </span>
                        <p class="text-sm font-bold text-slate-700">Nothing here</p>
                    </div>
                </div>
            @else
                <div class="p-3 sm:p-5">
                    {{-- Mobile cards --}}
                    <div class="space-y-3 md:hidden">
                        @foreach($offers as $offer)
                            @php
                                $hasReceipt = $offer->dispatch_receipt_path && auth()->user()?->can('viewReceipt', $offer);
                                $showActions = auth()->user()?->can('approve', $offer)
                                    || auth()->user()?->can('reject', $offer)
                                    || auth()->user()?->can('dispatch', $offer)
                                    || $hasReceipt;
                            @endphp
                            <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="break-words text-sm font-bold text-slate-900">{{ $offer->person_name }}</p>
                                        <p class="mt-0.5 break-words text-xs text-slate-500">{{ $offer->person_phone }}</p>
                                    </div>
                                    <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyle[$offer->status] ?? $statusDefault }}">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
                                </div>

                                <p class="mt-2 text-xs text-slate-500">
                                    <span class="font-semibold text-cyan-700">{{ $offer->store->name }}</span> · By {{ $offer->creator?->name }}
                                </p>

                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Amount</p>
                                        <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-900">{{ $naira($offer->amount) }}</p>
                                    </div>
                                    <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">To repay</p>
                                        <p class="mt-1 break-words text-sm font-bold tabular-nums text-indigo-900">{{ $naira($offer->repayable_amount) }}</p>
                                    </div>
                                    <div class="col-span-2 rounded-lg border border-blue-100 bg-blue-50/70 p-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-blue-700">Repay by</p>
                                        <p class="mt-1 text-sm font-bold text-blue-900">{{ $offer->due_date->format('j M Y') }}</p>
                                    </div>
                                </div>

                                @if($offer->approver || $offer->dispatcher)
                                    <div class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-xs text-slate-500">
                                        @if($offer->approver)<p>Approved by <span class="font-medium text-slate-800">{{ $offer->approver->name }}</span></p>@endif
                                        @if($offer->dispatcher)<p>Sent by <span class="font-medium text-slate-800">{{ $offer->dispatcher->name }}</span>@if($offer->dispatch_reference) · {{ $offer->dispatch_reference }}@endif</p>@endif
                                    </div>
                                @endif

                                @if($offer->submitted_at)
                                    <details class="mt-3 rounded-lg border border-indigo-100 bg-indigo-50/40 text-xs text-slate-600">
                                        <summary class="flex min-h-10 cursor-pointer items-center px-3 font-semibold text-indigo-700">Details</summary>
                                        <dl class="space-y-1 border-t border-indigo-100 px-3 py-2">
                                            <div class="break-words"><dt class="inline text-slate-500">Email:</dt> <dd class="inline">{{ $offer->person_email }}</dd></div>
                                            @can('viewPersonalDetails', $offer)<div class="break-words"><dt class="inline text-slate-500">Address:</dt> <dd class="inline">{{ $offer->person_address }}</dd></div>@endcan
                                            <div class="break-words"><dt class="inline text-slate-500">Bank:</dt> <dd class="inline">{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code }} ending {{ $offer->account_last_four }}</dd></div>
                                            <div class="break-words"><dt class="inline text-slate-500">Account name:</dt> <dd class="inline">{{ $offer->account_name }}</dd></div>
                                            <div class="break-words"><dt class="inline text-slate-500">Terms:</dt> <dd class="inline">version {{ $offer->consent_terms_version }}, accepted {{ $offer->consented_at?->format('j M Y, H:i') }}</dd></div>
                                        </dl>
                                    </details>
                                @endif

                                @if($showActions)
                                    <div class="mt-3 flex flex-col gap-2 border-t border-slate-100 pt-3">
                                        @can('approve', $offer)
                                            <button type="button" data-open-dialog="credit-approve-{{ $offer->id }}" class="oy-btn oy-btn-primary min-h-10 w-full justify-center">Approve</button>
                                        @endcan
                                        @can('reject', $offer)
                                            <button type="button" data-open-dialog="credit-reject-{{ $offer->id }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center">Reject</button>
                                        @endcan
                                        @can('dispatch', $offer)
                                            <button type="button" data-open-dialog="credit-dispatch-{{ $offer->id }}" class="oy-btn oy-btn-primary min-h-10 w-full justify-center">Dispatch</button>
                                        @endcan
                                        @if($offer->dispatch_receipt_path)
                                            @can('viewReceipt', $offer)
                                                <a href="{{ route('store-credit.manage.receipt', $offer) }}" target="_blank" rel="noopener" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center">Receipt</a>
                                            @endcan
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>

                    {{-- Tablet and desktop table --}}
                    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Store</th>
                                    <th scope="col" class="px-4 py-3">Person</th>
                                    <th scope="col" class="px-4 py-3 text-right text-emerald-700">Amount</th>
                                    <th scope="col" class="px-4 py-3 text-right text-indigo-700">To repay</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">Repay by</th>
                                    <th scope="col" class="px-4 py-3">Status</th>
                                    <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($offers as $offer)
                                    <tr class="align-top transition hover:bg-slate-50/70">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ $offer->store->name }}</p>
                                            <p class="text-xs text-slate-500">By {{ $offer->creator?->name }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ $offer->person_name }}</p>
                                            <p class="text-xs text-slate-500">{{ $offer->person_phone }}</p>
                                            @if($offer->submitted_at)
                                                <details class="mt-2 text-xs text-slate-600">
                                                    <summary class="inline-flex cursor-pointer items-center rounded-full bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">Details</summary>
                                                    <dl class="mt-2 space-y-0.5">
                                                        <div><dt class="inline text-slate-500">Email:</dt> <dd class="inline">{{ $offer->person_email }}</dd></div>
                                                        @can('viewPersonalDetails', $offer)<div><dt class="inline text-slate-500">Address:</dt> <dd class="inline">{{ $offer->person_address }}</dd></div>@endcan
                                                        <div><dt class="inline text-slate-500">Bank:</dt> <dd class="inline">{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code }} ending {{ $offer->account_last_four }}</dd></div>
                                                        <div><dt class="inline text-slate-500">Account name:</dt> <dd class="inline">{{ $offer->account_name }}</dd></div>
                                                        <div><dt class="inline text-slate-500">Terms:</dt> <dd class="inline">version {{ $offer->consent_terms_version }}, accepted {{ $offer->consented_at?->format('j M Y, H:i') }}</dd></div>
                                                    </dl>
                                                </details>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($offer->amount) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-indigo-800">{{ $naira($offer->repayable_amount) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $offer->due_date->format('j M Y') }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyle[$offer->status] ?? $statusDefault }}">{{ \Illuminate\Support\Str::headline($offer->status) }}</span>
                                            @if($offer->approver)<p class="mt-1 text-xs text-slate-500">Approved by {{ $offer->approver->name }}</p>@endif
                                            @if($offer->dispatcher)<p class="text-xs text-slate-500">Sent by {{ $offer->dispatcher->name }}@if($offer->dispatch_reference) · {{ $offer->dispatch_reference }}@endif</p>@endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap justify-end gap-2">
                                                @can('approve', $offer)
                                                    <button type="button" data-open-dialog="credit-approve-{{ $offer->id }}" class="oy-btn oy-btn-primary">Approve</button>
                                                @endcan
                                                @can('reject', $offer)
                                                    <button type="button" data-open-dialog="credit-reject-{{ $offer->id }}" class="oy-btn oy-btn-secondary">Reject</button>
                                                @endcan
                                                @can('dispatch', $offer)
                                                    <button type="button" data-open-dialog="credit-dispatch-{{ $offer->id }}" class="oy-btn oy-btn-primary">Dispatch</button>
                                                @endcan
                                                @if($offer->dispatch_receipt_path)
                                                    @can('viewReceipt', $offer)
                                                        <a href="{{ route('store-credit.manage.receipt', $offer) }}" target="_blank" rel="noopener" class="oy-btn oy-btn-secondary">Receipt</a>
                                                    @endcan
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $offers->links() }}</div>
            @endif
        </section>
    @endif

    {{-- Dialogs --}}
    @foreach($offers as $offer)
        @can('approve', $offer)
            <dialog id="credit-approve-{{ $offer->id }}"
                    aria-labelledby="credit-approve-title-{{ $offer->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('store-credit.manage.approve', $offer) }}" data-submit-spinner data-loading-text="Approving…">
                    @csrf
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-emerald-50/60 px-5 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <h3 id="credit-approve-title-{{ $offer->id }}" class="text-base font-bold tracking-tight text-slate-900">Approve this offer?</h3>
                    </div>
                    <div class="p-5">
                        <p class="text-sm text-slate-600">
                            {{ $offer->person_name }} at {{ $offer->store->name }} will be approved for {{ $naira($offer->amount) }}
                            (to repay {{ $naira($offer->repayable_amount) }} by {{ $offer->due_date->format('j F Y') }}). The limits are checked again when you confirm.
                        </p>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Not yet</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Approve</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('reject', $offer)
            <dialog id="credit-reject-{{ $offer->id }}"
                    aria-labelledby="credit-reject-title-{{ $offer->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('store-credit.manage.reject', $offer) }}" data-submit-spinner data-loading-text="Rejecting…">
                    @csrf
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-rose-50/60 px-5 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </span>
                        <h3 id="credit-reject-title-{{ $offer->id }}" class="text-base font-bold tracking-tight text-slate-900">Reject this offer?</h3>
                    </div>
                    <div class="space-y-4 p-5">
                        <p class="text-sm text-slate-600">The link for {{ $offer->person_name }} will stop working.</p>
                        <div>
                            <label for="reject-reason-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Reason (at least 10 characters)</label>
                            <textarea id="reject-reason-{{ $offer->id }}" name="reason" rows="3" required minlength="10" maxlength="500"
                                      class="mt-1.5 {{ $inputBase }} {{ $inputOk }}"></textarea>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Keep it</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Reject offer</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('dispatch', $offer)
            <dialog id="credit-dispatch-{{ $offer->id }}"
                    aria-labelledby="credit-dispatch-title-{{ $offer->id }}"
                    class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('store-credit.manage.dispatch', $offer) }}" enctype="multipart/form-data" data-submit-spinner data-loading-text="Saving…">
                    @csrf
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-amber-50/60 px-5 py-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg>
                        </span>
                        <h3 id="credit-dispatch-title-{{ $offer->id }}" class="text-base font-bold tracking-tight text-slate-900">Record the dispatch</h3>
                    </div>

                    <div class="max-h-[70vh] space-y-4 overflow-y-auto p-5">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-slate-800">
                            <p class="font-semibold">Send {{ $naira($offer->amount) }} to:</p>
                            <p class="mt-1 break-words">{{ config('banks.'.$offer->bank_code) ?? $offer->bank_code }}</p>
                            <p class="break-words">{{ $offer->account_name }}</p>
                            <p class="break-all font-mono text-base font-bold tracking-wider">{{ $offer->account_number }}</p>
                        </div>
                        <p class="text-xs text-slate-500">Send the money first, then upload proof of the transfer. This does not touch the store's cash.</p>

                        <div>
                            <label for="dispatch-reference-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Transfer reference</label>
                            <input id="dispatch-reference-{{ $offer->id }}" name="dispatch_reference" type="text" required minlength="3" maxlength="100" autocomplete="off"
                                   class="mt-1.5 {{ $inputBase }} {{ $inputOk }}">
                        </div>
                        <div>
                            <label for="dispatch-receipt-{{ $offer->id }}" class="block text-sm font-semibold text-slate-700">Receipt image <span class="font-normal text-slate-500">(JPG, PNG or WebP, up to 5 MB)</span></label>
                            <input id="dispatch-receipt-{{ $offer->id }}" name="receipt" type="file" required accept="image/jpeg,image/png,image/webp"
                                   class="{{ $fileInput }}">
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                        <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Record dispatch</button>
                    </div>
                </form>
            </dialog>
        @endcan
    @endforeach
</div>
@endsection