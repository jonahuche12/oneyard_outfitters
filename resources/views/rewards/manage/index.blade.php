@extends('layouts.app')

@section('content')
@php
    $tabs = ['attention' => 'Needs attention', 'progress' => 'In progress', 'delivered' => 'Delivered', 'closed' => 'Cancelled / expired', 'all' => 'All'];
    $tabIcons = [
        'attention' => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/>',
        'progress'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'delivered' => '<path d="m5 12 4 4L19 6"/>',
        'closed'    => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'all'       => '<path d="M3 3h8v8H3zM13 3h8v8h-8zM3 13h8v8H3zM13 13h8v8h-8z"/>',
    ];
    $tone = [
        'pending' => 'bg-slate-100 text-slate-700 ring-slate-200', 'sent' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'claimed' => 'bg-indigo-50 text-indigo-700 ring-indigo-200', 'delivering' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'failed' => 'bg-red-50 text-red-700 ring-red-200',
        'unknown' => 'bg-amber-50 text-amber-700 ring-amber-200', 'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'expired' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];
    $mask = fn ($p) => substr((string) $p, 0, 4).'****'.substr((string) $p, -3);
    $tz = config('stores.timezone', 'Africa/Lagos');
@endphp
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page hero, actions and tabs --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <span data-rewards-state="{{ $rewardsOn ? 'on' : 'off' }}" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold sm:text-xs {{ $rewardsOn ? 'bg-emerald-400/15 text-emerald-300' : 'bg-rose-400/15 text-rose-300' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $rewardsOn ? 'bg-emerald-300' : 'bg-rose-300' }}"></span>
                        Rewards are {{ $rewardsOn ? 'ON' : 'OFF' }}
                    </span>
                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Customer rewards</h1>
                    <p class="mt-1 text-xs text-slate-400 sm:text-sm">Airtime rewards earned from store sales. Phone numbers are masked.</p>
                </div>

                <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:justify-end sm:gap-3">
                    @can('viewTiers', \App\Models\CustomerReward::class)
                        <a href="{{ route('rewards.tiers.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:px-4">
                            <svg class="h-5 w-5 text-violet-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 7v5c0 4.5 3.2 7.5 8 9 4.8-1.5 8-4.5 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg>
                            Reward tiers
                        </a>
                    @endcan
                    <a href="{{ route('rewards.manage.report') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:px-4">
                        <svg class="h-5 w-5 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                        Cost report
                    </a>
                    @if ($canSwitch)
                        <button type="button" data-switch-open class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-3 text-xs font-bold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-white/60 sm:px-4 {{ $rewardsOn ? 'border border-rose-300/30 bg-rose-400/15 text-rose-200 hover:bg-rose-400/25' : 'bg-emerald-500 text-emerald-950 hover:bg-emerald-400' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v9"/><path d="M6.4 6.4a8 8 0 1 0 11.2 0"/></svg>
                            {{ $rewardsOn ? 'Switch off' : 'Switch on' }}
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <nav class="flex gap-1.5 overflow-x-auto border-t border-slate-100 bg-slate-50 px-3 py-2.5 sm:px-4" aria-label="Reward tabs">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('rewards.manage.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                   class="inline-flex min-h-10 shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-indigo-300 {{ $tab === $key ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-200' }}">
                    <svg class="h-4 w-4 {{ $tab === $key ? 'text-white' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">{!! $tabIcons[$key] ?? '' !!}</svg>
                    {{ $label }}
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    {{-- Filters --}}
    <form method="GET" action="{{ route('rewards.manage.index') }}" class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center sm:p-4">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="relative min-w-0 flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </span>
            <input type="search" name="q" value="{{ $search }}" placeholder="Sale number, or last 4 digits of the phone"
                   class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </div>
        <select name="store_id" class="min-h-10 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100 sm:w-52">
            <option value="">All stores</option>
            @foreach ($stores as $store)
                <option value="{{ $store->id }}" @selected($storeId === $store->id)>{{ $store->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-xl bg-indigo-700 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-300 sm:flex-none">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/></svg>
                Filter
            </button>
            @if ($search !== '' || $storeId)
                <a href="{{ route('rewards.manage.index', ['tab' => $tab]) }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 sm:flex-none">Clear</a>
            @endif
        </div>
    </form>

    {{-- Rewards list --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7"/><path d="M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7Zm0 0h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7Z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">{{ $tabs[$tab] ?? 'Rewards' }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Reward records for the selected view and filters.</p>
                </div>
            </div>
        </div>

        @if ($rewards->isEmpty())
            <div class="m-3 rounded-xl border border-dashed border-indigo-200 bg-indigo-50/40 px-4 py-10 text-center sm:m-5">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-100 text-indigo-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 12v9H4v-9M2 7h20v5H2zM12 21V7"/></svg>
                </span>
                <p class="mt-3 text-sm font-bold text-slate-700" data-rewards-empty>No rewards in this view.</p>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
                @foreach ($rewards as $reward)
                    <article data-reward-card class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Sale</p>
                                <a href="{{ route('rewards.manage.show', $reward) }}" class="mt-0.5 block break-words text-sm font-bold text-indigo-700 hover:underline">{{ $reward->sale?->sale_number ?? '—' }}</a>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $tone[$reward->status] ?? $tone['pending'] }}">{{ ucfirst($reward->status) }}</span>
                                @if ($reward->needs_review_at)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/></svg>review</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2.5">
                            <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                <p class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>Reward</p>
                                <p class="mt-1 text-sm font-bold tabular-nums text-emerald-900">₦{{ number_format((float) $reward->reward_amount, 0) }}</p>
                            </div>
                            <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5">
                                <p class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-700"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19.5" r="1"/></svg>Network</p>
                                <p class="mt-1 text-sm font-bold text-indigo-900">{{ $reward->network ? strtoupper($reward->network) : '—' }}</p>
                            </div>
                        </div>

                        <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Store</span>
                                <span class="min-w-0 break-words text-right font-medium text-slate-800">{{ $reward->store?->name ?? '—' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Phone</span>
                                <span class="font-mono font-medium text-slate-800">{{ $mask($reward->phone) }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Created</span>
                                <span class="text-right font-medium text-slate-800">{{ $reward->created_at?->timezone($tz)->format('j M Y, g:i a') }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Tablet and desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Sale</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Store</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Phone</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-emerald-700">Reward</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-indigo-700">Network</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($rewards as $reward)
                            <tr data-reward-row class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 font-semibold"><a href="{{ route('rewards.manage.show', $reward) }}" class="text-indigo-700 hover:underline">{{ $reward->sale?->sale_number ?? '—' }}</a></td>
                                <td class="px-4 py-3 text-slate-700">{{ $reward->store?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ $mask($reward->phone) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-bold tabular-nums text-emerald-800">₦{{ number_format((float) $reward->reward_amount, 0) }}</td>
                                <td class="px-4 py-3 font-medium text-slate-700">{{ $reward->network ? strtoupper($reward->network) : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $tone[$reward->status] ?? $tone['pending'] }}">{{ ucfirst($reward->status) }}</span>
                                    @if ($reward->needs_review_at)<span class="ml-1 inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/></svg>review</span>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $reward->created_at?->timezone($tz)->format('j M Y, g:i a') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-4">{{ $rewards->links() }}</div>
        @endif
    </section>

    @if ($canSwitch)
        @php $nextOn = ! $rewardsOn; @endphp
        <dialog id="rewards-switch" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('rewards.manage.switch') }}" class="space-y-3 p-4 sm:p-6" data-submit-spinner>
                @csrf
                <input type="hidden" name="enabled" value="{{ $nextOn ? '1' : '0' }}">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-950 sm:text-lg">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $nextOn ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v9"/><path d="M6.4 6.4a8 8 0 1 0 11.2 0"/></svg>
                    </span>
                    {{ $nextOn ? 'Switch rewards on' : 'Switch rewards off' }}
                </h2>
                @if ($nextOn)
                    <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">Rewards resume for new sales. Sales recorded while rewards were off earn nothing, and a claim link whose message was due while off was skipped, so use Resend claim link on that reward.</p>
                @else
                    <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">While rewards are off, new sales earn no reward and claim links are not sent or resent. The customer claim page shows "temporarily unavailable" without using up the link. Rewards already claimed or being delivered still finish.</p>
                @endif
                <div>
                    <label for="switch-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                    <textarea id="switch-reason" name="switch_reason" rows="3" required minlength="10" maxlength="300"
                              class="mt-1.5 block w-full rounded-lg border {{ $errors->has('switch_reason') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('switch_reason') }}</textarea>
                    @error('switch_reason') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('switch_enabled') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" data-switch-close class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Saving..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">{{ $nextOn ? 'Switch on' : 'Switch off' }}</button>
                </div>
            </form>
        </dialog>
        <script>
            (function () {
                var dialog = document.getElementById('rewards-switch');
                if (!dialog) { return; }
                document.querySelectorAll('[data-switch-open]').forEach(function (button) {
                    button.addEventListener('click', function () { dialog.showModal(); });
                });
                dialog.querySelectorAll('[data-switch-close]').forEach(function (button) {
                    button.addEventListener('click', function () { dialog.close(); });
                });
            })();
        </script>
        @if (session('reopen') === 'rewards-switch' || $errors->has('switch_reason') || $errors->has('switch_enabled'))
            <script>document.getElementById('rewards-switch')?.showModal?.();</script>
        @endif
    @endif
</div>
@endsection