@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusClass = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'suspended' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'closed' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];

    $icons = [
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6M18 14a4 4 0 0 1 3 4v2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );

    $field = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 sm:text-sm';
    $columns = 'lg:grid-cols-[minmax(0,2fr)_6rem_minmax(0,1.2fr)_minmax(0,1.2fr)_5rem_minmax(0,1.3fr)]';
    $label = 'text-xs font-semibold text-slate-500 lg:sr-only';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity and principal waiting --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-bold text-slate-200">
                {{ $ico('users', 'h-3.5 w-3.5') }}
                Arbitrage · Partners
            </span>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Arbitrage partners</h1>
            <p class="mt-2 max-w-3xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                Partners are enrolled by giving a staff account the Arbitrage Partner role. A deposit recorded here on a partner's
                behalf still has to be confirmed by someone else in finance. Terms version in force: {{ $termsVersion }}.
            </p>
        </div>

        <div class="flex items-start gap-3 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:px-6 sm:py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">{{ $ico('clock', 'h-4 w-4') }}</span>
            <p class="min-w-0 pt-1.5">
                Principal waiting to be released: <span class="font-bold tabular-nums">{{ $naira($dueTotal) }}</span>
                ({{ $dueCount }} {{ $dueCount === 1 ? 'request' : 'requests' }}).
                @can('viewAny', \App\Models\ArbitragePrincipalWithdrawal::class)
                    <a class="ml-1 font-semibold text-indigo-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" href="{{ route('arbitrage.principal.index') }}">See the countdown</a>
                @endcan
            </p>
        </div>
    </section>

    {{-- Partners --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">{{ $ico('users') }}</span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Partners</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Status, terms, principal and pending activity.</p>
            </div>
        </div>

        @if ($partners->isEmpty())
            <div class="p-4 sm:p-6">
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">{{ $ico('inbox', 'h-6 w-6') }}</span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No partners yet.</p>
                </div>
            </div>
        @else
            {{-- Column headings (desktop) --}}
            <div aria-hidden="true" class="hidden gap-4 border-b border-slate-200 bg-slate-50 px-6 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 lg:grid {{ $columns }}">
                <span>Partner</span><span>Status</span><span>Terms</span><span class="text-right">Principal</span><span>Deposits waiting</span><span>Principal withdrawal</span>
            </div>

            {{-- One record per partner: card on small screens, row on desktop --}}
            <div class="space-y-3 bg-slate-50/50 p-3 lg:space-y-0 lg:divide-y lg:divide-slate-100 lg:bg-white lg:p-0">
                @foreach ($partners as $partner)
                    @php
                        $pw = $withdrawals[$partner->user_id] ?? null;
                        $waiting = $pending[$partner->user_id] ?? 0;
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4 lg:rounded-none lg:border-0 lg:px-6 lg:shadow-none">
                        <dl class="grid grid-cols-2 gap-3 text-sm md:grid-cols-3 lg:items-start lg:gap-4 {{ $columns }}">
                            <div class="col-span-2 flex min-w-0 items-center gap-3 md:col-span-2 lg:col-span-1">
                                <dt class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('user', 'h-4 w-4') }}<span class="sr-only">Partner</span></dt>
                                <dd class="min-w-0">
                                    <p class="break-words font-bold text-slate-900">{{ $partner->user->name }}</p>
                                    <p class="break-all text-xs text-slate-500">{{ $partner->user->email }}</p>
                                </dd>
                            </div>
                            <div class="col-span-2 md:col-span-1">
                                <dt class="sr-only">Status</dt>
                                <dd><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass[$partner->status] ?? 'bg-slate-100 text-slate-700 ring-slate-200' }}">{{ ucfirst($partner->status) }}</span></dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="{{ $label }}">Terms</dt>
                                <dd class="font-medium text-slate-800">
                                    @if ($partner->terms_accepted_at && $partner->terms_version === $termsVersion)
                                        Accepted {{ $partner->terms_accepted_at->format('d M Y') }}
                                    @else
                                        <span class="text-amber-700">Not accepted</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="min-w-0 lg:text-right">
                                <dt class="{{ $label }}">Principal</dt>
                                <dd class="break-words font-bold tabular-nums text-indigo-900">{{ $naira($principal[$partner->user_id] ?? '0.00') }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $label }}">Deposits waiting</dt>
                                <dd class="font-bold tabular-nums {{ $waiting > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $waiting }}</dd>
                            </div>
                            <div class="col-span-2 min-w-0 md:col-span-3 lg:col-span-1">
                                <dt class="{{ $label }}">Principal withdrawal</dt>
                                <dd>
                                    @if ($pw)
                                        @php $d = $pw->daysRemaining(); @endphp
                                        <p class="font-semibold tabular-nums text-slate-900">{{ $naira($pw->amount) }}</p>
                                        @if ($d === 0)
                                            <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Ready to release</span>
                                        @else
                                            <span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $d <= 7 ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-slate-100 text-slate-700 ring-slate-200' }}">{{ $d }} {{ $d === 1 ? 'day' : 'days' }} remaining</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        @can('submitFor', [\App\Models\ArbitrageDeposit::class, $partner->user])
                            <details class="group mt-3 rounded-lg border border-indigo-100 bg-white">
                                <summary class="flex min-h-10 cursor-pointer list-none items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-200 [&::-webkit-details-marker]:hidden">
                                    {{ $ico('plus', 'h-4 w-4 transition group-open:rotate-45') }}Record a deposit
                                </summary>
                                <form method="POST" action="{{ route('arbitrage.partners.deposits.store', $partner) }}"
                                      enctype="multipart/form-data" class="grid gap-3 border-t border-indigo-100 p-3 sm:grid-cols-2 lg:grid-cols-4"
                                      data-submit-spinner>
                                    @csrf
                                    <label class="block text-xs font-semibold text-slate-700">Amount
                                        <input name="amount" type="text" inputmode="decimal" required placeholder="Amount (min {{ number_format($depositMinimum) }})" class="{{ $field }}">
                                    </label>
                                    <label class="block text-xs font-semibold text-slate-700">Method
                                        <select name="method" class="{{ $field }}">
                                            <option value="bank_transfer">Bank transfer</option>
                                            <option value="cash">Cash</option>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-semibold text-slate-700">Reference
                                        <input name="reference" type="text" maxlength="100" placeholder="Reference (bank transfers)" class="{{ $field }}">
                                    </label>
                                    <label class="block min-w-0 text-xs font-semibold text-slate-700">Proof (image or PDF)
                                        <input name="proof" type="file" accept="image/*,application/pdf" class="mt-1 block w-full rounded-lg border border-dashed border-slate-300 bg-slate-50/70 p-2 text-sm text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-700">
                                    </label>
                                    <div class="flex justify-end sm:col-span-2 lg:col-span-4">
                                        <button type="submit" data-loading-text="Saving..." class="oy-btn oy-btn-primary min-h-10 w-full justify-center sm:w-auto">Record deposit</button>
                                    </div>
                                </form>
                            </details>
                        @endcan
                    </article>
                @endforeach
            </div>

            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $partners->links() }}</div>
        @endif
    </section>
</div>
@endsection