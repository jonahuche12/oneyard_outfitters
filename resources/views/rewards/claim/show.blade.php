@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-3 py-6 sm:px-6 sm:py-10">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Reward hero --}}
            <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-6 text-white sm:px-6 sm:py-8">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7"/><path d="M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7Zm0 0h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7Z"/></svg>
                    Thank-you reward
                </span>

                <div class="mt-4 flex items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-400/15 text-emerald-300 ring-1 ring-emerald-300/30">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18h3"/><path d="M12 6v6M9.5 8.5 12 6l2.5 2.5"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-3xl font-bold tabular-nums tracking-tight sm:text-4xl">&#8358;{{ number_format((float) $amount, 0) }}</h1>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-300">free airtime</p>
                    </div>
                </div>
            </div>

            {{-- Recipient number --}}
            <div class="border-b border-slate-200 bg-gradient-to-r from-sky-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Sent to the number on record</p>
                        <p class="mt-1 break-words text-base font-bold tabular-nums text-slate-900">{{ $maskedPhone }}</p>
                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">It will be sent to the number we have on record for you.</p>
                    </div>
                </div>
            </div>

            <style>
    .oy-net-check { opacity: 0; transform: scale(.6); transition: opacity .15s, transform .15s; }
    .oy-net-choice input:checked + .oy-net-card {
        border-color: #4338ca; background-color: #4f46e5; color: #fff;
        box-shadow: 0 0 0 3px #c7d2fe;
    }
    .oy-net-choice input:checked + .oy-net-card .oy-net-icon { background-color: rgba(255,255,255,.2); color: #fff; }
    .oy-net-choice input:checked + .oy-net-card .oy-net-check { opacity: 1; transform: scale(1); }
    .oy-net-choice input:focus-visible + .oy-net-card { outline: 2px solid #818cf8; outline-offset: 2px; }
</style>
            <form method="POST" action="{{ route('rewards.claim.store', $token) }}" class="space-y-5 p-4 sm:p-6" data-submit-spinner>
                @csrf

                {{-- Network --}}
                <fieldset>
                    <legend class="flex items-center gap-2 text-sm font-bold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0"/><path d="M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg></span>
                        Choose your network
                    </legend>
                    <div class="mt-3 grid grid-cols-2 gap-2.5">
                        @foreach ($networks as $key => $label)
                            <label class="oy-net-choice relative block cursor-pointer">
                                <input type="radio" name="network" value="{{ $key }}" required @checked(old('network') === $key) class="sr-only">
                                <span class="oy-net-card flex min-h-12 items-center gap-2.5 rounded-xl border-2 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition {{ $errors->has('network') ? 'border-red-300' : 'border-slate-300' }} hover:border-indigo-300 hover:bg-indigo-50/50">
                                    <span class="oy-net-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19.5" r="1"/></svg></span>
                                    <span class="min-w-0 flex-1 break-words">{{ $label }}</span>
                                    <span class="oy-net-check flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white text-indigo-700" aria-hidden="true"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 4 4L19 6"/></svg></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('network') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </fieldset>

                {{-- Product type --}}
                @if (count($products) === 1)
                    <input type="hidden" name="product_type" value="{{ $products[0] }}">
                @else
                    <fieldset>
                        <legend class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18h3"/></svg></span>
                            Airtime or data
                        </legend>
                        <div class="mt-3 grid grid-cols-2 gap-2.5">
                            @foreach ($products as $product)
                                <label class="relative block cursor-pointer">
                                    <input type="radio" name="product_type" value="{{ $product }}" required @checked(old('product_type') === $product) class="peer sr-only">
                                    <span class="flex min-h-12 items-center gap-2.5 rounded-xl border bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition {{ $errors->has('product_type') ? 'border-red-300' : 'border-slate-300' }} hover:border-emerald-300 hover:bg-emerald-50/50 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-900 peer-checked:ring-1 peer-checked:ring-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                            @if ($product === 'data')
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M2 9a14 14 0 0 1 20 0"/><circle cx="12" cy="19.5" r="1"/></svg>
                                            @else
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M10.5 18h3"/></svg>
                                            @endif
                                        </span>
                                        <span class="min-w-0 break-words">{{ ucfirst($product) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
                @error('product_type') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                {{-- Claim action --}}
                <div class="space-y-3 border-t border-slate-100 pt-4">
                    <button type="submit" data-loading-text="Claiming..."
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300 focus:ring-offset-2">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Claim reward
                    </button>

                    <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                        <p class="text-xs leading-relaxed text-amber-900">This link works once. The reward goes only to the number shown above.</p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection