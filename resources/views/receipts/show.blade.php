@extends('layouts.public')

@section('content')
@php
    $money = fn ($v) => '₦'.number_format((float) $v, 2);
    $hasBalance = (float) $unpaid > 0;
    $itemCount = $sale->items->count();
@endphp
<section class="bg-slate-50">
    <div class="mx-auto max-w-2xl space-y-4 px-3 py-6 sm:space-y-5 sm:px-6 sm:py-10">

        {{-- Receipt identity --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/></svg>
                        Receipt
                    </span>
                    <span class="rounded-full bg-cyan-400/15 px-2.5 py-1 text-[10px] font-bold text-cyan-300 sm:text-xs">{{ $sale->sale_number }}</span>
                </div>

                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $sale->store->name }}</h1>

                <div class="mt-3 space-y-1.5 text-xs text-slate-300 sm:text-sm">
                    <p class="flex items-center gap-2">
                        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <span>{{ $sale->sold_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i a') }}</span>
                    </p>
                    @if ($sale->customer_name)
                        <p class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></svg>
                            <span class="min-w-0 break-words">For {{ $sale->customer_name }}</span>
                        </p>
                    @endif
                </div>
            </div>

            {{-- Balance snapshot --}}
            <div class="grid grid-cols-3 divide-x divide-slate-100 border-t border-slate-200 bg-slate-50/60">
                <div class="px-3 py-3 text-center sm:px-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total</p>
                    <p class="mt-1 break-words text-xs font-bold tabular-nums text-slate-900 sm:text-sm">{{ $money($sale->total_amount) }}</p>
                </div>
                <div class="px-3 py-3 text-center sm:px-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Paid</p>
                    <p class="mt-1 break-words text-xs font-bold tabular-nums text-emerald-800 sm:text-sm">{{ $money($paid) }}</p>
                </div>
                <div class="px-3 py-3 text-center sm:px-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider {{ $hasBalance ? 'text-amber-700' : 'text-slate-500' }}">Balance</p>
                    <p class="mt-1 break-words text-xs font-bold tabular-nums sm:text-sm {{ $hasBalance ? 'text-amber-800' : 'text-slate-900' }}">{{ $money($unpaid) }}</p>
                </div>
            </div>
        </div>

        {{-- Items --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Items</h2>
                <span class="ml-auto shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }}</span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($sale->items as $line)
                    <div class="flex items-start justify-between gap-3 px-4 py-3 text-sm transition hover:bg-slate-50/70 sm:px-6">
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-slate-900">{{ $line->stockItem?->description ?: $line->stockItem?->name ?: 'Item' }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }} &times; {{ $money($line->unit_selling_price) }}</p>
                        </div>
                        <p class="shrink-0 font-bold tabular-nums text-slate-900">{{ $money($line->line_total) }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Totals --}}
            <dl class="space-y-2 border-t border-slate-200 bg-slate-50/60 px-4 py-4 text-sm sm:px-6">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-600">Total</dt>
                    <dd class="font-bold tabular-nums text-slate-950">{{ $money($sale->total_amount) }}</dd>
                </div>
                @if (bccomp($returnValue, '0', 2) > 0)
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-rose-700">Returned</dt>
                        <dd class="font-semibold tabular-nums text-rose-800">&minus;{{ $money($returnValue) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-600">Net total</dt>
                        <dd class="font-bold tabular-nums text-slate-950">{{ $money($net) }}</dd>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-emerald-700">Paid</dt>
                    <dd class="font-semibold tabular-nums text-emerald-800">{{ $money($paid) }}</dd>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl border p-3 sm:p-4 {{ $hasBalance ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }}">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $hasBalance ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                            @if ($hasBalance)
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            @else
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <dt class="text-sm font-bold {{ $hasBalance ? 'text-amber-900' : 'text-emerald-900' }}">Balance</dt>
                            <p class="text-[11px] font-medium {{ $hasBalance ? 'text-amber-700' : 'text-emerald-700' }}">{{ $hasBalance ? 'Outstanding' : 'Settled' }}</p>
                        </div>
                    </div>
                    <dd class="shrink-0 text-base font-bold tabular-nums sm:text-lg {{ $hasBalance ? 'text-amber-900' : 'text-emerald-900' }}">{{ $money($unpaid) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Payments --}}
        @if ($sale->payments->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-blue-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                    </span>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Payments</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($sale->payments as $payment)
                        <li class="flex items-start justify-between gap-3 px-4 py-3 text-sm transition hover:bg-slate-50/70 sm:px-6">
                            <span class="min-w-0 text-slate-700">{{ $payment->paid_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y') }} &middot; {{ ucfirst(str_replace('_', ' ', (string) $payment->payment_method)) }}</span>
                            <span class="shrink-0 font-bold tabular-nums text-emerald-800">{{ $money($payment->amount) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Returns --}}
        @if ($returns->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-rose-50 via-white to-amber-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 ring-1 ring-rose-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg>
                    </span>
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Returns</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($returns as $return)
                        <li class="flex items-start justify-between gap-3 px-4 py-3 text-sm transition hover:bg-slate-50/70 sm:px-6">
                            <span class="min-w-0 text-slate-700">{{ $return->created_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y') }} &middot; {{ rtrim(rtrim((string) $return->quantity, '0'), '.') }} returned</span>
                            <span class="shrink-0 font-bold tabular-nums text-rose-800">{{ $money($return->return_value) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</section>
@endsection