@extends('layouts.app')

@section('content')
@php
    $tz = config('stores.timezone', 'Africa/Lagos');
    $fmt = fn ($d) => $d ? $d->timezone($tz)->format('j M Y, g:i a') : '—';
    $naira = fn ($v) => '₦'.number_format((float) $v, 0);
    $cap = (string) config('rewards.max_reward', '500');
    $activeTiers = $tiers->where('is_active', true)->values();
    $activeCount = $activeTiers->count();
    $reopen = session('reopen');
    $labels = ['created' => 'Added', 'updated' => 'Reward changed', 'activated' => 'Switched on', 'deactivated' => 'Switched off', 'seeded' => 'Seeded'];
    $fieldNames = ['reward_amount', 'is_active', 'tier', 'reason'];
    $upTo = function ($tier) use ($activeTiers, $naira) {
        if (! $tier->is_active) {
            return '—';
        }
        $next = $activeTiers->first(fn ($t) => bccomp((string) $t->min_amount, (string) $tier->min_amount, 2) > 0);
        return $next ? $naira(bcsub((string) $next->min_amount, '1', 0)) : 'and above';
    };
@endphp
<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">

    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('rewards.manage.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                All rewards
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-violet-300 ring-1 ring-white/15">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 7v5c0 4.5 3.2 7.5 8 9 4.8-1.5 8-4.5 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Reward tiers</h1>
                        <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                            A sale earns the reward of the highest active tier its amount reaches. Rewards already created keep the amount they were given.
                            The most any reward can be is {{ $naira($cap) }}.
                        </p>
                    </div>
                </div>

                @if ($canManage)
                    <button type="button" data-open-dialog="tier-add"
                            class="inline-flex min-h-12 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 text-sm font-bold text-emerald-950 shadow-sm transition hover:bg-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-200 sm:w-auto">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Add a tier
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- Try an amount --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-sky-50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M12 11h2M16 11h0M8 15h2M12 15h2M16 15h0"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Try an amount</h2>
            </div>
        </div>
        <div class="p-3 sm:p-5">
            <form method="GET" action="{{ route('rewards.tiers.index') }}" class="flex flex-col gap-2 sm:flex-row">
                <div class="relative min-w-0 flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                    <input type="text" inputmode="decimal" name="try" value="{{ $try }}" placeholder="Sale amount, for example 25000"
                           class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white py-2 pl-8 pr-3 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-indigo-700 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    Check
                </button>
            </form>
            @if ($tryChecked)
                @if ($tryResult)
                    <div class="mt-3 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3" data-try-result="{{ $tryResult['reward_amount'] }}">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></span>
                        <p class="min-w-0 text-sm text-emerald-900">A sale of {{ $naira((float) $try) }} earns {{ $naira($tryResult['reward_amount']) }} (tier from {{ $naira($tryResult['tier_min_amount']) }}).</p>
                    </div>
                @else
                    <div class="mt-3 flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3" data-try-none>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-600"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg></span>
                        <p class="min-w-0 text-sm text-slate-700">No reward for that amount, or the amount is not valid.</p>
                    </div>
                @endif
            @endif
        </div>
    </section>

    {{-- Tiers --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-violet-50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20h4v-6H4zM10 20h4V9h-4zM16 20h4V4h-4z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Tiers</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Sale ranges and the reward each one earns.</p>
                </div>
            </div>
        </div>

        {{-- Mobile cards --}}
        <div class="space-y-3 bg-slate-50/50 p-3 md:hidden">
            @foreach ($tiers as $tier)
                <article data-tier-card class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Sales from</p>
                            <p class="mt-0.5 text-base font-bold tabular-nums text-slate-900">{{ $naira($tier->min_amount) }}</p>
                        </div>
                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $tier->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">{{ $tier->is_active ? 'On' : 'Off' }}</span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2.5">
                        <div class="rounded-lg border border-sky-100 bg-sky-50/70 p-2.5">
                            <p class="text-xs font-semibold text-sky-700">Up to</p>
                            <p class="mt-1 text-sm font-bold tabular-nums text-sky-900">{{ $upTo($tier) }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                            <p class="text-xs font-semibold text-emerald-700">Reward</p>
                            <p class="mt-1 text-sm font-bold tabular-nums text-emerald-900">{{ $naira($tier->reward_amount) }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3 text-xs">
                        <span class="text-slate-500">Updated</span>
                        <span class="text-right font-medium text-slate-800">{{ $fmt($tier->updated_at) }}</span>
                    </div>

                    @if ($canManage)
                        <button type="button" data-open-dialog="tier-edit-{{ $tier->id }}" class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>Edit
                        </button>
                    @endif
                </article>
            @endforeach
        </div>

        {{-- Tablet and desktop table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                    <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Sales from</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Up to</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-emerald-700">Reward</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Updated</th>
                        @if ($canManage)<th scope="col" class="px-4 py-3"><span class="sr-only">Edit</span></th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($tiers as $tier)
                        <tr data-tier-row class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-3 font-semibold tabular-nums text-slate-900">{{ $naira($tier->min_amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 tabular-nums text-slate-600">{{ $upTo($tier) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-bold tabular-nums text-emerald-800">{{ $naira($tier->reward_amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $tier->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">{{ $tier->is_active ? 'On' : 'Off' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $fmt($tier->updated_at) }}</td>
                            @if ($canManage)
                                <td class="px-4 py-3 text-right">
                                    <button type="button" data-open-dialog="tier-edit-{{ $tier->id }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>Edit
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($activeCount === 0)
            <div class="flex items-start gap-3 border-t border-amber-200 bg-amber-50 px-4 py-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5h.01"/></svg></span>
                <p class="min-w-0 text-sm text-amber-900">No tier is on, so no new rewards are being created.</p>
            </div>
        @endif
    </section>

    {{-- History --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 ring-1 ring-slate-200"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">History</h2>
            </div>
        </div>

        @if ($audits->isEmpty())
            <div class="m-3 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center sm:m-5">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-500"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <p class="mt-3 text-sm font-bold text-slate-700">No changes recorded yet.</p>
            </div>
        @else
            <ol class="space-y-2 p-3 text-sm sm:p-5" data-tier-history>
                @foreach ($audits as $audit)
                    @php
                        $old = $audit->old_values['reward_amount'] ?? null;
                        $new = $audit->new_values['reward_amount'] ?? null;
                    @endphp
                    <li class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/50 px-3 py-2.5">
                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-indigo-500 ring-4 ring-indigo-100"></span>
                        <div class="min-w-0">
                            <span class="font-semibold text-slate-900">{{ $labels[$audit->action] ?? $audit->action }}</span>
                            <span class="text-slate-600"> &middot; tier from {{ $naira($audit->new_values['min_amount'] ?? $audit->tier?->min_amount) }}</span>
                            @if ($old !== null && $new !== null && $old !== $new)
                                <span class="font-semibold text-emerald-700"> &middot; {{ $naira($old) }} &rarr; {{ $naira($new) }}</span>
                            @endif
                            <span class="text-slate-500"> &middot; {{ $fmt($audit->created_at) }}@if ($audit->actor) &middot; {{ $audit->actor->name }}@endif</span>
                            @if ($audit->reason)<p class="mt-1 break-words text-slate-600">{{ $audit->reason }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($canManage)
        {{-- Add tier dialog --}}
        <dialog id="tier-add" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            @php $mine = $reopen === 'tier-add'; @endphp
            <form method="POST" action="{{ route('rewards.tiers.store') }}" class="space-y-3 p-4 sm:p-6" data-submit-spinner>
                @csrf
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-950 sm:text-lg">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>
                    Add a tier
                </h2>
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">The lower bound cannot be changed later. To move a threshold, add a new tier and switch the old one off.</p>

                <div>
                    <label for="tier-add-min" class="block text-sm font-semibold text-slate-800">Sales from (₦, at least 1,000)</label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                        <input id="tier-add-min" type="number" name="min_amount" min="1000" step="1" required value="{{ $mine ? old('min_amount') : '' }}"
                               class="block w-full rounded-lg border {{ $mine && $errors->has('min_amount') ? 'border-red-300' : 'border-slate-300' }} bg-white py-2.5 pl-8 pr-3 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    </div>
                    @if ($mine) @error('min_amount') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror @endif
                </div>

                <div>
                    <label for="tier-add-reward" class="block text-sm font-semibold text-emerald-800">Reward (₦, up to {{ $naira($cap) }})</label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                        <input id="tier-add-reward" type="number" name="reward_amount" min="1" max="{{ (int) $cap }}" step="1" required value="{{ $mine ? old('reward_amount') : '' }}"
                               class="block w-full rounded-lg border {{ $mine && $errors->has('reward_amount') ? 'border-red-300' : 'border-slate-300' }} bg-white py-2.5 pl-8 pr-3 text-sm text-slate-900 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    </div>
                    @if ($mine) @error('reward_amount') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror @endif
                </div>

                <div>
                    <label for="tier-add-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                    <textarea id="tier-add-reason" name="reason" rows="3" required minlength="10" maxlength="300"
                              class="mt-1.5 block w-full rounded-lg border {{ $mine && $errors->has('reason') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500">{{ $mine ? old('reason') : '' }}</textarea>
                    @if ($mine) @error('reason') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror @endif
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Adding..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Add tier</button>
                </div>
            </form>
        </dialog>

        {{-- Edit tier dialogs --}}
        @foreach ($tiers as $tier)
            @php $mine = $reopen === 'tier-edit-'.$tier->id; @endphp
            <dialog id="tier-edit-{{ $tier->id }}" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('rewards.tiers.update', $tier) }}" class="space-y-3 p-4 sm:p-6" data-submit-spinner>
                    @csrf
                    @method('PATCH')
                    <h2 class="flex items-center gap-2 text-base font-bold text-slate-950 sm:text-lg">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg></span>
                        Tier from {{ $naira($tier->min_amount) }}
                    </h2>

                    <div>
                        <label for="tier-reward-{{ $tier->id }}" class="block text-sm font-semibold text-emerald-800">Reward (₦, up to {{ $naira($cap) }})</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                            <input id="tier-reward-{{ $tier->id }}" type="number" name="reward_amount" min="1" max="{{ (int) $cap }}" step="1" required
                                   value="{{ $mine ? old('reward_amount') : (int) $tier->reward_amount }}"
                                   class="block w-full rounded-lg border {{ $mine && $errors->has('reward_amount') ? 'border-red-300' : 'border-slate-300' }} bg-white py-2.5 pl-8 pr-3 text-sm text-slate-900 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>

                    <input type="hidden" name="is_active" value="0">
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm font-semibold text-slate-800">
                        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" @checked($mine ? old('is_active') === '1' : $tier->is_active)>
                        This tier is on
                    </label>

                    @if ($tier->is_active && $activeCount === 1)
                        <label class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                            <input type="checkbox" name="confirm_none" value="1" class="mt-0.5 h-4 w-4 rounded border-amber-300 text-amber-600 focus:ring-amber-500" @checked($mine && old('confirm_none') === '1')>
                            This is the last tier that is on. If I switch it off, no new rewards will be created.
                        </label>
                    @endif

                    <div>
                        <label for="tier-reason-{{ $tier->id }}" class="block text-sm font-semibold text-slate-800">Reason</label>
                        <textarea id="tier-reason-{{ $tier->id }}" name="reason" rows="3" required minlength="10" maxlength="300"
                                  class="mt-1.5 block w-full rounded-lg border {{ $mine && $errors->has('reason') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500">{{ $mine ? old('reason') : '' }}</textarea>
                    </div>

                    @if ($mine)
                        @foreach ($fieldNames as $field)
                            @error($field) <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @endforeach
                    @endif

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                        <button type="submit" data-loading-text="Saving..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Save</button>
                    </div>
                </form>
            </dialog>
        @endforeach

        @if ($reopen && $errors->any())
            <script>document.getElementById(@json($reopen))?.showModal?.();</script>
        @endif
    @endif
</div>
@endsection