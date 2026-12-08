@extends('layouts.app')

@section('content')
@php
    $naira = fn ($v) => '₦'.number_format((float) $v, 2);

    $icons = [
        'withdraw' => '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'cash' => '<path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'alert' => '<path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'eye' => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/>',
    ];
    $ico = fn (string $name, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>'
    );

    $field = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 sm:text-sm';
    $releaseBtn = 'inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300';
    $summary = 'flex min-h-10 cursor-pointer list-none items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-200 [&::-webkit-details-marker]:hidden';
@endphp

<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-[#102a43] px-4 py-5 text-white sm:px-6 sm:py-7">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                {{ $ico('withdraw', 'h-3.5 w-3.5') }}
                Arbitrage · Finance
            </span>
            <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Principal withdrawals</h1>
            <p class="mt-2 max-w-3xl text-xs leading-relaxed text-slate-300 sm:text-sm">
                Partners give {{ $noticeDays }} days' notice. Principal keeps earning until it is released. Use the countdown to plan cash.
                Released money goes to the partner's wallet; they withdraw it from there.
            </p>
        </div>
    </section>

    {{-- Key figures --}}
    <div class="grid gap-3 sm:grid-cols-3 sm:gap-4">
        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('list') }}</span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Open requests</p>
                <p class="mt-1 text-lg font-bold tabular-nums tracking-tight text-indigo-950 sm:text-xl">{{ $open->count() }}</p>
            </div>
        </div>
        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-3 shadow-sm sm:p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700">{{ $ico('cash') }}</span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Total to release</p>
                <p class="mt-1 break-words text-lg font-bold tabular-nums tracking-tight text-sky-950 sm:text-xl">{{ $naira($total) }}</p>
            </div>
        </div>
        <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3 shadow-sm sm:p-4">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">{{ $ico('clock') }}</span>
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Due within 7 days</p>
                <p class="mt-1 text-lg font-bold tabular-nums tracking-tight text-amber-950 sm:text-xl">{{ $dueSoon }}</p>
            </div>
        </div>
    </div>

    @if ($errors->has('withdrawal') || $errors->has('reference'))
        <div class="flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
            {{ $ico('alert', 'mt-0.5 h-4 w-4 shrink-0') }}
            <span class="min-w-0 break-words">{{ $errors->first('withdrawal') ?: $errors->first('reference') }}</span>
        </div>
    @endif

    {{-- Open requests --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">{{ $ico('withdraw') }}</span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Open requests</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Notices waiting for release.</p>
            </div>
        </div>

        @if ($open->isEmpty())
            <div class="p-4 sm:p-6">
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">{{ $ico('inbox', 'h-6 w-6') }}</span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No principal withdrawals are waiting.</p>
                </div>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @foreach ($open as $row)
                    @php $days = $row->daysRemaining(); @endphp
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-start justify-between gap-3 p-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">{{ $ico('user', 'h-4 w-4') }}</span>
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-bold text-slate-900">{{ $row->user->name }}</h3>
                                    <p class="truncate text-xs text-slate-500">{{ $row->user->email }}</p>
                                </div>
                            </div>
                            @if ($days === 0)
                                <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Ready to release</span>
                            @elseif ($days <= 7)
                                <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">{{ $days }} days remaining</span>
                            @else
                                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">{{ $days }} days remaining</span>
                            @endif
                        </div>

                        <div class="px-3 pb-3">
                            <div class="rounded-lg border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3">
                                <p class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700">{{ $ico('cash', 'h-3.5 w-3.5') }}Amount</p>
                                <p class="mt-1 text-lg font-bold tabular-nums text-emerald-950">{{ $naira($row->amount) }}</p>
                            </div>
                            <dl class="mt-2.5 grid grid-cols-2 gap-2.5 text-xs">
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Requested</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $row->requested_on->format('d M Y') }}</dd>
                                </div>
                                <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <dt class="font-semibold text-slate-500">Releasable from</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $row->matures_on->format('d M Y') }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/70 p-3">
                            @can('release', $row)
                                @if ($days === 0)
                                    <details class="rounded-lg border border-emerald-100 bg-white">
                                        <summary class="{{ $summary }}">{{ $ico('check', 'h-4 w-4') }}Release</summary>
                                        <form method="POST" action="{{ route('arbitrage.principal.release', $row) }}" class="space-y-2.5 border-t border-emerald-100 p-3"
                                              data-submit-spinner data-loading-text="Releasing...">
                                            @csrf
                                            <input name="reference" type="text" maxlength="100" placeholder="Reference (optional)" class="{{ $field }}">
                                            <button type="submit" class="{{ $releaseBtn }}">Release {{ $naira($row->amount) }}</button>
                                        </form>
                                    </details>
                                @else
                                    <p class="text-xs text-slate-500">Not yet releasable</p>
                                @endif
                            @else
                                <p class="flex items-center gap-1.5 text-xs text-slate-500">{{ $ico('eye', 'h-3.5 w-3.5') }}View only</p>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Partner</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">Amount</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Requested</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Releasable from</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Countdown</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white align-top">
                        @foreach ($open as $row)
                            @php $days = $row->daysRemaining(); @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $row->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $row->user->email }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ $naira($row->amount) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row->requested_on->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $row->matures_on->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($days === 0)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Ready to release</span>
                                    @elseif ($days <= 7)
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">{{ $days }} days remaining</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200">{{ $days }} days remaining</span>
                                    @endif
                                </td>
                                <td class="min-w-[14rem] px-4 py-3">
                                    @can('release', $row)
                                        @if ($days === 0)
                                            <details class="rounded-lg border border-emerald-100 bg-white">
                                                <summary class="{{ $summary }}">{{ $ico('check', 'h-4 w-4') }}Release</summary>
                                                <form method="POST" action="{{ route('arbitrage.principal.release', $row) }}" class="w-60 max-w-full space-y-2.5 border-t border-emerald-100 p-3"
                                                      data-submit-spinner data-loading-text="Releasing...">
                                                    @csrf
                                                    <input name="reference" type="text" maxlength="100" placeholder="Reference (optional)" class="{{ $field }}">
                                                    <button type="submit" class="{{ $releaseBtn }}">Release {{ $naira($row->amount) }}</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="text-xs text-slate-500">Not yet releasable</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-500">View only</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Recent history --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-amber-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">{{ $ico('history') }}</span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Recent history</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Released and cancelled requests.</p>
            </div>
        </div>
        @if ($history->isEmpty())
            <div class="p-4 sm:p-6">
                <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">{{ $ico('inbox', 'h-6 w-6') }}</span>
                    <p class="mt-3 text-sm font-bold text-slate-700">Nothing released or cancelled yet.</p>
                </div>
            </div>
        @else
            <ul class="divide-y divide-slate-100 text-sm text-slate-700">
                @foreach ($history as $row)
                    <li class="flex items-start gap-3 px-4 py-3 sm:px-6">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $row->status === 'released' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $ico($row->status === 'released' ? 'check' : 'clock', 'h-3.5 w-3.5') }}
                        </span>
                        <span class="min-w-0 break-words">
                            {{ $row->user->name }}: {{ $naira($row->amount) }},
                            {{ $row->status === 'released' ? 'released '.optional($row->released_at)->format('d M Y').($row->releaser ? ' by '.$row->releaser->name : '') : 'cancelled '.optional($row->cancelled_at)->format('d M Y') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection