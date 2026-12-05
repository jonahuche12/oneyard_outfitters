@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusClass = [
        'pending' => 'bg-amber-100 text-amber-800',
        'confirmed' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-rose-100 text-rose-800',
    ];
    $isDraft = str_starts_with(strtolower($termsVersion), 'draft') || str_starts_with(strtolower($termsVersion), 'placeholder');
@endphp

<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Arbitrage partnership</h1>
        <p class="mt-1 text-sm text-slate-600">
            Your principal earns a share of the weekly partner pool. Only your principal is guaranteed; the weekly share
            varies with store profit and can be nothing in a loss week.
        </p>
    </div>

    @if (! $partner)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            Your account has partner access but no partner profile yet. Please ask an administrator to enrol you.
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-indigo-700">Principal</p>
                <p class="mt-2 text-2xl font-semibold text-indigo-950">{{ $naira($principal) }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-emerald-700">Earned to date</p>
                <p class="mt-2 text-2xl font-semibold text-emerald-950">{{ $naira($earned) }}</p>
            </div>
            <div class="rounded-2xl border border-sky-100 bg-sky-50 p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-sky-700">Reinvested</p>
                <p class="mt-2 text-2xl font-semibold text-sky-950">{{ $naira($reinvested) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Available in wallet</p>
                <p class="mt-2 text-2xl font-semibold text-slate-950">{{ $naira($available) }}</p>
                <p class="mt-2 text-xs">
                    <a class="text-indigo-700 underline" href="{{ route('wallet.index') }}">Wallet</a>
                    &middot;
                    <a class="text-indigo-700 underline" href="{{ route('wallet.withdrawals') }}">Withdraw</a>
                </p>
            </div>
        </div>

        <p class="text-xs text-slate-500">
            New principal counts from the first weekly cycle that starts after it is confirmed (or, for reinvestments, after the day you reinvest).
        </p>

        @include('arbitrage.partner.progress')
        @include('arbitrage.partner.expected', ['counted' => $position['counted']])
        @include('arbitrage.partner.principal-withdrawal')

        @if (! $termsOk)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Accept the terms to continue</h2>
                <p class="mt-1 text-sm text-slate-600">
                    You must accept the current partnership terms (version {{ $termsVersion }}) before you can declare a deposit or reinvest. <a href="{{ route('arbitrage.terms') }}" target="_blank" rel="noopener" class="font-medium text-indigo-700 underline">Read the terms</a>.
                </p>
                @if ($isDraft)
                    <p class="mt-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                        These terms are a draft and have not been reviewed by a lawyer.
                    </p>
                @endif
                <form method="POST" action="{{ route('arbitrage.partner.terms') }}" class="mt-4" data-submit-spinner data-loading-text="Saving...">
                    @csrf
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        I accept the terms
                    </button>
                </form>
            </div>
        @else
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Pay with Paystack (instant)</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Pay by card or bank through Paystack. Your deposit is confirmed automatically once the payment is verified, with no waiting for finance.
                    Minimum {{ $naira($depositMinimum) }}.
                </p>
                <form method="POST" action="{{ route('arbitrage.partner.paystack') }}" class="mt-4 flex flex-wrap items-end gap-3"
                      data-submit-spinner data-loading-text="Opening Paystack...">
                    @csrf
                    <div class="grow">
                        <label for="ps-amount" class="block text-sm font-medium text-slate-700">Amount (₦)</label>
                        <input id="ps-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                        Pay with Paystack
                    </button>
                </form>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">Declare a deposit</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Minimum {{ $naira($depositMinimum) }}. Finance confirms it after checking your payment.
                    </p>

                    <form method="POST" action="{{ route('arbitrage.partner.deposits.store') }}" enctype="multipart/form-data"
                          class="mt-4 space-y-4" data-submit-spinner data-loading-text="Submitting...">
                        @csrf
                        <div>
                            <label for="dep-amount" class="block text-sm font-medium text-slate-700">Amount (₦)</label>
                            <input id="dep-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="dep-method" class="block text-sm font-medium text-slate-700">Method</label>
                            <select id="dep-method" name="method" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="bank_transfer" @selected(old('method', 'bank_transfer') === 'bank_transfer')>Bank transfer</option>
                                <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                            </select>
                            @error('method')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="dep-reference" class="block text-sm font-medium text-slate-700">Transfer reference (required for bank transfers)</label>
                            <input id="dep-reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}"
                                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('reference')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="dep-proof" class="block text-sm font-medium text-slate-700">Proof of payment (JPG, PNG, WebP or PDF, up to 5 MB)</label>
                            <input id="dep-proof" name="proof" type="file" accept="image/*,application/pdf" class="mt-1 block w-full text-sm">
                            @error('proof')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Declare deposit
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">Reinvest earnings</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Move earnings from your wallet into principal. It becomes principal from the next weekly cycle and cannot be cancelled.
                        Minimum {{ $naira($reinvestMinimum) }}. You can reinvest up to {{ $naira($reinvestable) }}.
                    </p>

                    <form method="POST" action="{{ route('arbitrage.partner.reinvest') }}" class="mt-4 space-y-4"
                          data-submit-spinner data-loading-text="Reinvesting...">
                        @csrf
                        <div>
                            <label for="rein-amount" class="block text-sm font-medium text-slate-700">Amount (₦)</label>
                            <input id="rein-amount" name="amount" type="text" inputmode="decimal" value="{{ old('amount') }}"
                                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                            Reinvest
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-slate-900">My deposits</h2>
            </div>
            @if ($deposits->isEmpty())
                <p class="px-5 py-6 text-sm text-slate-500">You have not declared any deposits yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Declared</th>
                                <th class="px-5 py-3">Amount</th>
                                <th class="px-5 py-3">Method</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Counts from</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($deposits as $deposit)
                                <tr>
                                    <td class="px-5 py-3">{{ $deposit->created_at->format('d M Y') }}</td>
                                    <td class="px-5 py-3">{{ $naira($deposit->amount) }}</td>
                                    <td class="px-5 py-3">{{ ucfirst(str_replace('_', ' ', $deposit->method)) }}</td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-full px-2 py-1 text-xs font-medium {{ $statusClass[$deposit->status] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ ['awaiting_payment' => 'Awaiting payment', 'failed' => 'Payment failed'][$deposit->status] ?? ucfirst($deposit->status) }}
                                        </span>
                                        @if ($deposit->status === 'rejected' && $deposit->reject_reason)
                                            <p class="mt-1 text-xs text-slate-500">{{ $deposit->reject_reason }}</p>
                                        @endif
                                        @if ($deposit->status === 'failed' && $deposit->gateway_message)
                                            <p class="mt-1 text-xs text-slate-500">{{ $deposit->gateway_message }}</p>
                                        @endif
                                        @if ($deposit->status === 'awaiting_payment')
                                            <p class="mt-1 text-xs text-slate-500">Complete the payment on Paystack. This updates automatically.</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        {{ $deposit->effective_after ? 'After '.$deposit->effective_after->format('d M Y') : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-lg font-semibold text-slate-900">Weekly credits</h2>
            </div>
            @if ($credits->isEmpty())
                <p class="px-5 py-6 text-sm text-slate-500">No weekly credits yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Cycle</th>
                                <th class="px-5 py-3">Period</th>
                                <th class="px-5 py-3">Principal counted</th>
                                <th class="px-5 py-3">Credited</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($credits as $credit)
                                <tr>
                                    <td class="px-5 py-3">#{{ $credit->pool->cycle->cycle_number }}</td>
                                    <td class="px-5 py-3">
                                        {{ $credit->pool->cycle->start_date->format('d M') }} – {{ $credit->pool->cycle->end_date->format('d M Y') }}
                                    </td>
                                    <td class="px-5 py-3">{{ $naira($credit->principal) }}</td>
                                    <td class="px-5 py-3 font-medium">{{ $naira($credit->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @include('arbitrage.partner.funds', ['funds' => $funds])
    @endif
</div>
@endsection
