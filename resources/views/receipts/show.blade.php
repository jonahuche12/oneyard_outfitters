@extends('layouts.public')

@section('content')
@php $money = fn ($v) => '₦'.number_format((float) $v, 2); @endphp
<section class="bg-slate-50">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Receipt</p>
            <h1 class="mt-1 text-xl font-bold text-slate-950 sm:text-2xl">{{ $sale->store->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $sale->sale_number }} &middot; {{ $sale->sold_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y, g:i a') }}
            </p>
            @if ($sale->customer_name)
                <p class="mt-1 text-sm text-slate-600">For {{ $sale->customer_name }}</p>
            @endif

            <h2 class="mt-6 text-sm font-bold text-slate-950">Items</h2>
            <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                @foreach ($sale->items as $line)
                    <div class="flex items-start justify-between gap-3 px-3 py-2.5 text-sm">
                        <div class="min-w-0">
                            <p class="break-words font-medium text-slate-900">{{ $line->stockItem?->description ?: $line->stockItem?->name ?: 'Item' }}</p>
                            <p class="text-xs text-slate-500">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }} &times; {{ $money($line->unit_selling_price) }}</p>
                        </div>
                        <p class="shrink-0 font-semibold text-slate-900">{{ $money($line->line_total) }}</p>
                    </div>
                @endforeach
            </div>

            <dl class="mt-4 space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-600">Total</dt><dd class="font-semibold text-slate-950">{{ $money($sale->total_amount) }}</dd></div>
                @if (bccomp($returnValue, '0', 2) > 0)
                    <div class="flex justify-between"><dt class="text-slate-600">Returned</dt><dd class="text-slate-900">&minus;{{ $money($returnValue) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Net total</dt><dd class="font-semibold text-slate-950">{{ $money($net) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-slate-600">Paid</dt><dd class="text-slate-900">{{ $money($paid) }}</dd></div>
                <div class="flex justify-between border-t border-slate-100 pt-1.5"><dt class="font-semibold text-slate-700">Balance</dt><dd class="font-bold text-slate-950">{{ $money($unpaid) }}</dd></div>
            </dl>

            @if ($sale->payments->isNotEmpty())
                <h2 class="mt-6 text-sm font-bold text-slate-950">Payments</h2>
                <ul class="mt-2 space-y-1 text-sm text-slate-700">
                    @foreach ($sale->payments as $payment)
                        <li class="flex justify-between gap-3">
                            <span>{{ $payment->paid_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y') }} &middot; {{ ucfirst(str_replace('_', ' ', (string) $payment->payment_method)) }}</span>
                            <span class="font-medium">{{ $money($payment->amount) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($returns->isNotEmpty())
                <h2 class="mt-6 text-sm font-bold text-slate-950">Returns</h2>
                <ul class="mt-2 space-y-1 text-sm text-slate-700">
                    @foreach ($returns as $return)
                        <li class="flex justify-between gap-3">
                            <span>{{ $return->created_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('j M Y') }} &middot; {{ rtrim(rtrim((string) $return->quantity, '0'), '.') }} returned</span>
                            <span class="font-medium">{{ $money($return->return_value) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
@endsection
