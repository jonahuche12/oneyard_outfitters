@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusClass = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'confirmed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'awaiting_payment' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'failed' => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
    $statusLabel = fn ($s) => ['awaiting_payment' => 'Awaiting payment', 'failed' => 'Payment failed'][$s] ?? ucfirst($s);
    $isDraft = str_starts_with(strtolower($termsVersion), 'draft') || str_starts_with(strtolower($termsVersion), 'placeholder');

    $icons = [
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'repeat' => '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
        'wallet' => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><circle cx="16.5" cy="14.5" r="1"/>',
        'shield' => '<path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'alert' => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 20h16"/>',
        'cash' => '<path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/>',
        'calendar' => '<path d="M3 4h18v17H3zM8 2v4M16 2v4M3 9h18"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );

    // Shared field styles (16px on mobile avoids iOS Safari zoom-on-focus)
    $fieldBase = 'block min-h-11 w-full rounded-lg border bg-white py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1 sm:text-sm';
    $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $emeraldBtn = 'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300 sm:w-auto';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    {{ $ico('layers', 'h-3.5 w-3.5') }}
                    Arbitrage · Partner
                </span>
                @if ($partner)
                    @if ($termsOk)
                        <span class="rounded-full bg-emerald-400/15 px-2.5 py-1 text-[11px] font-bold text-emerald-300 sm:text-xs">Terms accepted</span>
                    @else
                        <span class="rounded-full bg-amber-400/15 px-2.5 py-1 text-[11px] font-bold text-amber-300 sm:text-xs">Terms not accepted</span>
                    @endif
                @endif
            </div>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Arbitrage partnership</h1>
            <p class="mt-2 max-w-3xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                Your principal earns a share of the weekly partner pool. The weekly share varies with store profit, is limited by a yearly ceiling,
                and can be nothing in a loss week.
            </p>
            @if ($partner)
                <div class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:gap-3">
                    <a href="{{ route('wallet.index') }}" class="flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:min-h-12 sm:flex-row sm:gap-2">
                        {{ $ico('wallet', 'h-5 w-5 text-cyan-300') }}Wallet
                    </a>
                    <a href="{{ route('wallet.withdrawals') }}" class="flex min-h-[68px] flex-col items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:min-h-12 sm:flex-row sm:gap-2">
                        {{ $ico('upload', 'h-5 w-5 text-emerald-300') }}Withdraw
                    </a>
                </div>
            @endif
        </div>
    </section>

    @if (! $partner)
        <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:p-5" role="status">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">{{ $ico('alert', 'h-4 w-4') }}</span>
            <p class="min-w-0 pt-1.5">Your account has partner access but no partner profile yet. Please ask an administrator to enrol you.</p>
        </div>
    @else
        {{-- Key figures --}}
        <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
            <div class="flex min-w-0 flex-col items-start gap-2 rounded-xl border sm:flex-row sm:gap-3 border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('layers') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Principal</p>
                    <p class="mt-1 break-words text-base font-bold tabular-nums tracking-tight text-indigo-950 sm:text-xl">{{ $naira($principal) }}</p>
                </div>
            </div>
            <div class="flex min-w-0 flex-col items-start gap-2 rounded-xl border sm:flex-row sm:gap-3 border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">{{ $ico('trend') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Earned to date</p>
                    <p class="mt-1 break-words text-base font-bold tabular-nums tracking-tight text-emerald-950 sm:text-xl">{{ $naira($earned) }}</p>
                </div>
            </div>
            <div class="flex min-w-0 flex-col items-start gap-2 rounded-xl border sm:flex-row sm:gap-3 border-sky-100 bg-gradient-to-br from-sky-50 to-white p-3 shadow-sm sm:p-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700">{{ $ico('repeat') }}</span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Reinvested</p>
                    <p class="mt-1 break-words text-base font-bold tabular-nums tracking-tight text-sky-950 sm:text-xl">{{ $naira($reinvested) }}</p>
                </div>
            </div>
            <div class="min-w-0 rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-3 shadow-sm sm:p-4">
                <div class="flex flex-col items-start gap-2 sm:flex-row sm:gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-200/70 text-slate-700">{{ $ico('wallet') }}</span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Available in wallet</p>
                        <p class="mt-1 break-words text-base font-bold tabular-nums tracking-tight text-slate-950 sm:text-xl">{{ $naira($available) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50/70 px-3 py-3 text-xs text-sky-900 sm:px-4 sm:text-sm">
            {{ $ico('info', 'mt-0.5 h-4 w-4 shrink-0 text-sky-600') }}
            <p class="min-w-0">New principal counts from the first weekly cycle that starts after it is confirmed (or, for reinvestments, after the day you reinvest).</p>
        </div>

        @include('arbitrage.partner.kyc-card')
        @if (! $termsOk)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-slate-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">{{ $ico('shield') }}</span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Accept the terms to continue</h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Required before you can declare a deposit or reinvest.</p>
                    </div>
                </div>
                <div class="p-4 sm:p-6">
                    <p class="text-sm text-slate-600">
                        You must accept the current partnership terms (version {{ $termsVersion }}) before you can declare a deposit or reinvest. <a href="{{ route('arbitrage.terms') }}" target="_blank" rel="noopener" class="font-semibold text-indigo-700 underline">Read the terms</a>.
                    </p>
                    @if ($isDraft)
                        <p class="mt-3 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                            {{ $ico('alert', 'mt-0.5 h-4 w-4 shrink-0 text-amber-600') }}
                            <span>These terms are a draft and have not been reviewed by a lawyer.</span>
                        </p>
                    @endif
                    <form method="POST" action="{{ route('arbitrage.partner.terms') }}" class="mt-4 border-t border-slate-100 pt-4" data-submit-spinner data-loading-text="Saving...">
                        @csrf
                        <button type="submit" class="oy-btn oy-btn-primary min-h-11 w-full justify-center sm:w-auto">
                            {{ $ico('check', 'h-4 w-4') }}I accept the terms
                        </button>
                    </form>
                </div>
            </section>
        @else
            @if ($kycBlocked)
                @php $kyc = \App\Models\ArbitrageKycSubmission::query()->where('user_id', auth()->id())->latest('revision')->first(); @endphp
                <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm sm:p-6" id="kyc-required" role="status">
                    <h2 class="flex items-center gap-2 text-base font-bold text-amber-900 sm:text-lg">{{ $ico('shield', 'h-5 w-5 shrink-0') }}Verify your identity before depositing</h2>
                    @if (! $kyc)
                        <p class="mt-1 text-sm text-amber-900">Deposits open once your identity details are approved.</p>
                        <a href="{{ route('arbitrage.partner.kyc.create') }}" class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300">Start verification</a>
                    @elseif ($kyc->status === 'submitted')
                        <p class="mt-1 text-sm text-amber-900">Your details are waiting for review. Deposits open once they are approved.</p>
                    @else
                        <p class="mt-1 text-sm text-amber-900">Your details were not approved: {{ $kyc->review_reason }}</p>
                        <a href="{{ route('arbitrage.partner.kyc.create') }}" class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300">Resubmit</a>
                    @endif
                </section>
            @endif

            @unless ($kycBlocked)
            <div class="grid gap-5 sm:gap-6 md:grid-cols-2">
                {{-- Paystack --}}
            <section class="flex flex-col overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-sky-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">{{ $ico('bolt') }}</span>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Make a payment</h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Card or bank payment, confirmed automatically.</p>
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-4 sm:p-6">
                    <p class="text-sm text-slate-600">
                        Pay by card or bank on a secure payment page. Your deposit is confirmed automatically once the payment is verified, with no waiting for finance.
                        Minimum {{ $naira($depositMinimum) }}.
                    </p>
                    <form method="POST" action="{{ route('arbitrage.partner.paystack') }}" class="mt-auto space-y-4 pt-4"
                          data-submit-spinner data-loading-text="Opening secure payment...">
                        @csrf
                        <div class="min-w-0">
                            <label for="ps-amount" class="block text-sm font-semibold text-emerald-800">Amount (₦)</label>
                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                <input id="ps-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                                       aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}"
                                       class="{{ $fieldBase }} pl-8 pr-3 {{ $errors->has('amount') ? $fieldBad : 'border-slate-300 focus:border-emerald-500 focus:ring-emerald-500' }}">
                            </div>
                            @error('amount')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="border-t border-slate-100 pt-4">
                            <button type="submit" class="{{ $emeraldBtn }}">
                            {{ $ico('bolt', 'h-4 w-4') }}Make payment
                        </button>
                        </div>
                    </form>
                </div>
            </section>

                {{-- Reinvest --}}
                <section class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">{{ $ico('repeat') }}</span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Reinvest earnings</h2>
                            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Move wallet earnings into principal.</p>
                        </div>
                    </div>
                    <div class="flex flex-1 flex-col p-4 sm:p-6">
                        <p class="text-sm text-slate-600">
                            Move earnings from your wallet into principal. It becomes principal from the next weekly cycle and cannot be cancelled.
                            Minimum {{ $naira($reinvestMinimum) }}. You can reinvest up to {{ $naira($reinvestable) }}.
                        </p>

                        <form method="POST" action="{{ route('arbitrage.partner.reinvest') }}" class="mt-auto space-y-4 pt-4"
                              data-submit-spinner data-loading-text="Reinvesting...">
                            @csrf
                            <div>
                                <label for="rein-amount" class="block text-sm font-semibold text-slate-800">Amount (₦)</label>
                                <div class="relative mt-1.5">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                    <input id="rein-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                                           class="{{ $fieldBase }} pl-8 pr-3 border-slate-300 focus:border-emerald-500 focus:ring-emerald-500">
                                </div>
                            </div>
                            <div class="border-t border-slate-100 pt-4">
                                <button type="submit" class="{{ $emeraldBtn }}">
                                    {{ $ico('repeat', 'h-4 w-4') }}Reinvest
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                @if (config('arbitrage.manual_deposits_enabled', false))
                {{-- Declare deposit --}}
                <section class="md:col-span-2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">{{ $ico('upload') }}</span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Declare a deposit</h2>
                            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Finance confirms it after checking your payment.</p>
                        </div>
                    </div>
                    <div class="p-4 sm:p-6">
                        <p class="text-sm text-slate-600">
                            Minimum {{ $naira($depositMinimum) }}.
                        </p>

                        <form method="POST" action="{{ route('arbitrage.partner.deposits.store') }}" enctype="multipart/form-data"
                              class="mt-4 space-y-4" data-submit-spinner data-loading-text="Submitting...">
                            @csrf
                            <div>
                                <label for="dep-amount" class="block text-sm font-semibold text-slate-800">Amount (₦)</label>
                                <div class="relative mt-1.5">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                    <input id="dep-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                                           aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}"
                                           class="{{ $fieldBase }} pl-8 pr-3 {{ $errors->has('amount') ? $fieldBad : $fieldOk }}">
                                </div>
                                @error('amount')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="dep-method" class="block text-sm font-semibold text-slate-800">Method</label>
                                <select id="dep-method" name="method"
                                        aria-invalid="{{ $errors->has('method') ? 'true' : 'false' }}"
                                        class="{{ $fieldBase }} mt-1.5 px-3 {{ $errors->has('method') ? $fieldBad : $fieldOk }}">
                                    <option value="bank_transfer" @selected(old('method', 'bank_transfer') === 'bank_transfer')>Bank transfer</option>
                                    <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                                </select>
                                @error('method')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="dep-reference" class="block text-sm font-semibold text-slate-800">Transfer reference (required for bank transfers)</label>
                                <input id="dep-reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}"
                                       aria-invalid="{{ $errors->has('reference') ? 'true' : 'false' }}"
                                       class="{{ $fieldBase }} mt-1.5 px-3 {{ $errors->has('reference') ? $fieldBad : $fieldOk }}">
                                @error('reference')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="dep-proof" class="block text-sm font-semibold text-slate-800">Proof of payment (JPG, PNG, WebP or PDF, up to 5 MB)</label>
                                <div class="mt-1.5 rounded-lg border border-dashed {{ $errors->has('proof') ? 'border-red-300' : 'border-slate-300' }} bg-slate-50/70 p-3">
                                    <input id="dep-proof" name="proof" type="file" accept="image/*,application/pdf"
                                           class="block w-full text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
                                </div>
                                @error('proof')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="border-t border-slate-100 pt-4">
                                <button type="submit" class="oy-btn oy-btn-primary min-h-11 w-full justify-center sm:w-auto">
                                    Declare deposit
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
                @endif
            </div>
            @endunless
        @endif

        @include('arbitrage.partner.progress')
        @include('arbitrage.partner.expected', ['counted' => $position['counted']])
        @include('arbitrage.partner.principal-withdrawal')

        @include('arbitrage.partner.auto-reinvest')

        {{-- My deposits --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-amber-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">{{ $ico('file') }}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">My deposits</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Deposits you have declared and their status.</p>
                </div>
            </div>
            @if ($deposits->isEmpty())
                <div class="p-4 sm:p-6">
                    <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">{{ $ico('inbox', 'h-6 w-6') }}</span>
                        <p class="mt-3 text-sm font-bold text-slate-700">You have not declared any deposits yet.</p>
                    </div>
                </div>
            @else
                {{-- Mobile cards --}}
                <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                    @foreach ($deposits as $deposit)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-lg font-bold tabular-nums text-slate-900">{{ $naira($deposit->amount) }}</p>
                                    <p class="text-xs text-slate-500">Declared {{ $deposit->created_at->format('d M Y') }}</p>
                                </div>
                                <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass[$deposit->status] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                                    {{ $statusLabel($deposit->status) }}
                                </span>
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-2.5 text-xs">
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Method</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ ucfirst(str_replace('_', ' ', $deposit->method)) }}</dd>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Counts from</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $deposit->effective_after ? 'After '.$deposit->effective_after->format('d M Y') : '—' }}</dd>
                                </div>
                            </dl>
                            @if (($deposit->status === 'rejected' && $deposit->reject_reason) || ($deposit->status === 'failed' && $deposit->gateway_message) || $deposit->status === 'awaiting_payment')
                                <div class="mt-2.5 space-y-1 border-t border-slate-100 pt-2.5 text-xs text-slate-500">
                                    @if ($deposit->status === 'rejected' && $deposit->reject_reason)
                                        <p class="break-words">{{ $deposit->reject_reason }}</p>
                                    @endif
                                    @if ($deposit->status === 'failed' && $deposit->gateway_message)
                                        <p class="break-words">{{ $deposit->gateway_message }}</p>
                                    @endif
                                    @if ($deposit->status === 'awaiting_payment')
                                        <p>Complete your payment. This status updates automatically.</p>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                {{-- Table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                            <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Declared</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-emerald-700">Amount</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Method</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Status</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Counts from</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white align-top">
                            @foreach ($deposits as $deposit)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-900">{{ $deposit->created_at->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($deposit->amount) }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ ucfirst(str_replace('_', ' ', $deposit->method)) }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass[$deposit->status] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                                            {{ $statusLabel($deposit->status) }}
                                        </span>
                                        @if ($deposit->status === 'rejected' && $deposit->reject_reason)
                                            <p class="mt-1 max-w-xs break-words text-xs text-slate-500">{{ $deposit->reject_reason }}</p>
                                        @endif
                                        @if ($deposit->status === 'failed' && $deposit->gateway_message)
                                            <p class="mt-1 max-w-xs break-words text-xs text-slate-500">{{ $deposit->gateway_message }}</p>
                                        @endif
                                        @if ($deposit->status === 'awaiting_payment')
                                            <p class="mt-1 max-w-xs text-xs text-slate-500">Complete your payment. This status updates automatically.</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">
                                        {{ $deposit->effective_after ? 'After '.$deposit->effective_after->format('d M Y') : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Weekly credits --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">{{ $ico('calendar') }}</span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Weekly credits</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Your share credited for each cycle.</p>
                </div>
            </div>
            @if ($credits->isEmpty())
                <div class="p-4 sm:p-6">
                    <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-8 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">{{ $ico('inbox', 'h-6 w-6') }}</span>
                        <p class="mt-3 text-sm font-bold text-slate-700">No weekly credits yet.</p>
                    </div>
                </div>
            @else
                {{-- Mobile cards --}}
                <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                    @foreach ($credits as $credit)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-slate-900">Cycle #{{ $credit->pool->cycle->cycle_number }}</h3>
                                    <p class="text-xs text-slate-500">{{ $credit->pool->cycle->start_date->format('d M') }} – {{ $credit->pool->cycle->end_date->format('d M Y') }}</p>
                                </div>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-2.5">
                                <div class="min-w-0 rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-indigo-700">Principal counted</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-indigo-950">{{ $naira($credit->principal) }}</p>
                                </div>
                                <div class="min-w-0 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-emerald-700">Credited</p>
                                    <p class="mt-1 break-words text-sm font-bold tabular-nums text-emerald-950">{{ $naira($credit->amount) }}</p>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Table --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                            <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Cycle</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Period</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-indigo-700">Principal counted</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3 text-right text-emerald-700">Credited</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($credits as $credit)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-900">#{{ $credit->pool->cycle->cycle_number }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">
                                        {{ $credit->pool->cycle->start_date->format('d M') }} – {{ $credit->pool->cycle->end_date->format('d M Y') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ $naira($credit->principal) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($credit->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @include('arbitrage.partner.funds', ['funds' => $funds])
    @endif
</div>
@endsection