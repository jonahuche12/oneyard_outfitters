@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);
    $statusClass = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'confirmed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-200',
    ];
    $tabs = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected', 'all' => 'All'];

    $icons = [
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'shield' => '<path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'eye' => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/>',
        'cash' => '<path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/>',
        'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
        'alert' => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );

    $confirmBtn = 'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300';
    $rejectBtn = 'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-300';
    $rejectField = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500 sm:text-sm';
    $summaryClass = 'flex min-h-10 cursor-pointer list-none items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-200 [&::-webkit-details-marker]:hidden';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-[#102a43] px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    {{ $ico('shield', 'h-3.5 w-3.5') }}
                    Arbitrage · Review
                </span>
                @if ($pendingCount > 0)
                    <span class="rounded-full bg-amber-400/15 px-2.5 py-1 text-[10px] font-bold text-amber-300 sm:text-xs">
                        {{ $pendingCount }} pending
                    </span>
                @endif
            </div>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Arbitrage deposits</h1>
            <p class="mt-2 max-w-3xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                Check each payment against the bank or cash records before confirming. A confirmed deposit counts as principal
                from the first weekly cycle that starts after today. You cannot confirm a deposit you recorded or that is your own.
            </p>
        </div>
    </section>

    {{-- Deposits review --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                {{ $ico('list') }}
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Deposit review</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Showing {{ strtolower($tabs[$status] ?? ucfirst((string) $status)) }} deposits</p>
            </div>
        </div>

        {{-- Status filter --}}
        <div class="border-b border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-6">
            <nav aria-label="Filter deposits by status" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('arbitrage.deposits.index', ['status' => $key]) }}"
                       @if ($status === $key) aria-current="page" @endif
                       class="inline-flex min-h-10 items-center justify-center gap-2 rounded-full px-4 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-indigo-300 {{ $status === $key ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-700 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                        {{ $label }}
                        @if ($key === 'pending' && $pendingCount > 0)
                            <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $status === $key ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $pendingCount }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($deposits->isEmpty())
            <div class="p-4 sm:p-6">
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">{{ $ico('inbox', 'h-6 w-6') }}</span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No deposits to show.</p>
                    <p class="mt-1 text-xs text-slate-500">Deposits matching this filter will appear here.</p>
                </div>
            </div>
        @else
            @if ($errors->has('reason'))
                <div class="mx-4 mt-4 flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 sm:mx-6" role="alert">
                    {{ $ico('alert', 'mt-0.5 h-4 w-4 shrink-0') }}
                    <span class="min-w-0 break-words">{{ $errors->first('reason') }}</span>
                </div>
            @endif

            {{-- Mobile cards --}}
            <div class="space-y-3 p-3 md:hidden">
                @foreach ($deposits as $deposit)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-start justify-between gap-3 p-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('user', 'h-4 w-4') }}</span>
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-bold text-slate-900">{{ $deposit->partner->name }}</h3>
                                    <p class="text-xs text-slate-500">{{ $deposit->created_at->format('d M Y H:i') }}</p>
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass[$deposit->status] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                                {{ ucfirst($deposit->status) }}
                            </span>
                        </div>

                        <div class="px-3 pb-3">
                            <div class="rounded-lg border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3">
                                <p class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700">{{ $ico('cash', 'h-3.5 w-3.5') }}Amount</p>
                                <p class="mt-1 text-lg font-bold tabular-nums text-emerald-950">{{ $naira($deposit->amount) }}</p>
                            </div>

                            <dl class="mt-2.5 grid grid-cols-2 gap-2.5 text-xs">
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Method</dt>
                                    <dd class="mt-0.5 break-words font-semibold text-slate-900">{{ ucfirst(str_replace('_', ' ', $deposit->method)) }}</dd>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Reference</dt>
                                    <dd class="mt-0.5 break-words font-semibold text-slate-900">{{ $deposit->reference ?: '—' }}</dd>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Proof</dt>
                                    <dd class="mt-0.5 font-semibold">
                                        @if ($deposit->proof_path)
                                            <a class="inline-flex items-center gap-1 text-indigo-700 underline" target="_blank" rel="noopener"
                                               href="{{ route('arbitrage.deposits.proof', $deposit) }}">{{ $ico('eye', 'h-3.5 w-3.5') }}View</a>
                                        @else
                                            <span class="text-slate-900">—</span>
                                        @endif
                                    </dd>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Recorded by</dt>
                                    <dd class="mt-0.5 break-words font-semibold text-slate-900">
                                        {{ $deposit->submitter->name }}
                                        @if ($deposit->submitted_by !== $deposit->user_id)
                                            <span class="block font-normal text-slate-500">on the partner's behalf</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            @if ($deposit->reviewer || $deposit->reject_reason)
                                <div class="mt-2.5 space-y-1 border-t border-slate-100 pt-2.5 text-xs text-slate-500">
                                    @if ($deposit->reviewer)
                                        <p>by {{ $deposit->reviewer->name }}</p>
                                    @endif
                                    @if ($deposit->reject_reason)
                                        <p class="break-words">{{ $deposit->reject_reason }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if ($deposit->status === 'pending')
                            <div class="space-y-2 border-t border-slate-100 bg-slate-50/70 p-3">
                                @can('confirm', $deposit)
                                    <form method="POST" action="{{ route('arbitrage.deposits.confirm', $deposit) }}"
                                          data-submit-spinner data-loading-text="Confirming...">
                                        @csrf
                                        <button type="submit" class="{{ $confirmBtn }} w-full">
                                            {{ $ico('check', 'h-4 w-4') }}Confirm
                                        </button>
                                    </form>
                                    <details class="rounded-lg border border-rose-100 bg-white">
                                        <summary class="{{ $summaryClass }}">{{ $ico('x', 'h-4 w-4') }}Reject</summary>
                                        <form method="POST" action="{{ route('arbitrage.deposits.reject', $deposit) }}" class="space-y-2 border-t border-rose-100 p-3"
                                              data-submit-spinner data-loading-text="Rejecting...">
                                            @csrf
                                            <textarea name="reason" rows="2" maxlength="500" required
                                                      placeholder="Reason (at least 10 characters)"
                                                      class="{{ $rejectField }}"></textarea>
                                            <button type="submit" class="{{ $rejectBtn }} w-full">Reject deposit</button>
                                        </form>
                                    </details>
                                @else
                                    <p class="flex items-start gap-2 text-xs text-slate-500">
                                        {{ $ico('lock', 'mt-0.5 h-3.5 w-3.5 shrink-0') }}
                                        <span>Another reviewer must confirm this deposit.</span>
                                    </p>
                                @endcan
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            {{-- Tablet and desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Partner</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">Amount</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Method</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Reference</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Proof</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Recorded by</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white align-top">
                        @foreach ($deposits as $deposit)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $deposit->partner->name }}</p>
                                    <p class="mt-0.5 whitespace-nowrap text-xs text-slate-500">{{ $deposit->created_at->format('d M Y H:i') }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($deposit->amount) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ ucfirst(str_replace('_', ' ', $deposit->method)) }}</td>
                                <td class="break-words px-4 py-3 text-slate-700">{{ $deposit->reference ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($deposit->proof_path)
                                        <a class="inline-flex items-center gap-1 font-semibold text-indigo-700 underline" target="_blank" rel="noopener"
                                           href="{{ route('arbitrage.deposits.proof', $deposit) }}">{{ $ico('eye', 'h-3.5 w-3.5') }}View</a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-800">
                                    {{ $deposit->submitter->name }}
                                    @if ($deposit->submitted_by !== $deposit->user_id)
                                        <span class="block text-xs text-slate-500">on the partner's behalf</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass[$deposit->status] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                                        {{ ucfirst($deposit->status) }}
                                    </span>
                                    @if ($deposit->reviewer)
                                        <p class="mt-1 text-xs text-slate-500">by {{ $deposit->reviewer->name }}</p>
                                    @endif
                                    @if ($deposit->reject_reason)
                                        <p class="mt-1 max-w-[16rem] break-words text-xs text-slate-500">{{ $deposit->reject_reason }}</p>
                                    @endif
                                </td>
                                <td class="min-w-[15rem] px-4 py-3">
                                    @if ($deposit->status === 'pending')
                                        @can('confirm', $deposit)
                                            <form method="POST" action="{{ route('arbitrage.deposits.confirm', $deposit) }}"
                                                  data-submit-spinner data-loading-text="Confirming...">
                                                @csrf
                                                <button type="submit" class="{{ $confirmBtn }}">
                                                    {{ $ico('check', 'h-4 w-4') }}Confirm
                                                </button>
                                            </form>
                                            <details class="mt-2 rounded-lg border border-rose-100 bg-white">
                                                <summary class="{{ $summaryClass }}">{{ $ico('x', 'h-4 w-4') }}Reject</summary>
                                                <form method="POST" action="{{ route('arbitrage.deposits.reject', $deposit) }}" class="space-y-2 border-t border-rose-100 p-3"
                                                      data-submit-spinner data-loading-text="Rejecting...">
                                                    @csrf
                                                    <textarea name="reason" rows="2" maxlength="500" required
                                                              placeholder="Reason (at least 10 characters)"
                                                              class="{{ $rejectField }} w-64 max-w-full"></textarea>
                                                    <button type="submit" class="{{ $rejectBtn }}">Reject deposit</button>
                                                </form>
                                            </details>
                                        @else
                                            <p class="flex items-start gap-2 text-xs text-slate-500">
                                                {{ $ico('lock', 'mt-0.5 h-3.5 w-3.5 shrink-0') }}
                                                <span>Another reviewer must confirm this deposit.</span>
                                            </p>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-4 py-3 sm:px-6">{{ $deposits->links() }}</div>
        @endif
    </section>
</div>
@endsection