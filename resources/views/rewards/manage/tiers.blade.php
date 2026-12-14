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
@endphp
<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8">
    <a href="{{ route('rewards.manage.index') }}" class="text-sm font-semibold text-indigo-700 hover:underline">&larr; All rewards</a>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Reward tiers</h1>
            <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                A sale earns the reward of the highest active tier its amount reaches. Rewards already created keep the amount they were given.
                The most any reward can be is {{ $naira($cap) }}.
            </p>
            @if ($canManage)
                <button type="button" data-open-dialog="tier-add"
                        class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-white px-4 text-sm font-bold text-slate-900 hover:bg-slate-100">Add a tier</button>
            @endif
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-base font-bold text-slate-950">Try an amount</h2>
        <form method="GET" action="{{ route('rewards.tiers.index') }}" class="mt-2 flex flex-col gap-2 sm:flex-row">
            <input type="text" inputmode="decimal" name="try" value="{{ $try }}" placeholder="Sale amount, for example 25000"
                   class="block min-h-10 min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <button type="submit" class="min-h-10 rounded-xl bg-slate-900 px-5 text-sm font-bold text-white hover:bg-slate-800">Check</button>
        </form>
        @if ($tryChecked)
            @if ($tryResult)
                <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800" data-try-result="{{ $tryResult['reward_amount'] }}">
                    A sale of {{ $naira((float) $try) }} earns {{ $naira($tryResult['reward_amount']) }} (tier from {{ $naira($tryResult['tier_min_amount']) }}).
                </p>
            @else
                <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700" data-try-none>No reward for that amount, or the amount is not valid.</p>
            @endif
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Sales from</th>
                        <th class="px-4 py-3">Up to</th>
                        <th class="px-4 py-3">Reward</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Updated</th>
                        @if ($canManage)<th class="px-4 py-3"><span class="sr-only">Edit</span></th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($tiers as $tier)
                        @php
                            $next = $tier->is_active
                                ? $activeTiers->first(fn ($t) => bccomp((string) $t->min_amount, (string) $tier->min_amount, 2) > 0)
                                : null;
                        @endphp
                        <tr data-tier-row>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ $naira($tier->min_amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                @if (! $tier->is_active) — @elseif ($next) {{ $naira(bcsub((string) $next->min_amount, '1', 0)) }} @else and above @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $naira($tier->reward_amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $tier->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">{{ $tier->is_active ? 'On' : 'Off' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $fmt($tier->updated_at) }}</td>
                            @if ($canManage)
                                <td class="px-4 py-3 text-right">
                                    <button type="button" data-open-dialog="tier-edit-{{ $tier->id }}" class="text-sm font-semibold text-indigo-700 hover:underline">Edit</button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($activeCount === 0)
            <p class="border-t border-slate-100 bg-amber-50 px-4 py-3 text-sm text-amber-800">No tier is on, so no new rewards are being created.</p>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-base font-bold text-slate-950">History</h2>
        @if ($audits->isEmpty())
            <p class="mt-2 text-sm text-slate-500">No changes recorded yet.</p>
        @else
            <ol class="mt-3 space-y-2 text-sm" data-tier-history>
                @foreach ($audits as $audit)
                    @php
                        $old = $audit->old_values['reward_amount'] ?? null;
                        $new = $audit->new_values['reward_amount'] ?? null;
                    @endphp
                    <li class="rounded-lg border border-slate-100 px-3 py-2">
                        <span class="font-semibold">{{ $labels[$audit->action] ?? $audit->action }}</span>
                        <span class="text-slate-600"> &middot; tier from {{ $naira($audit->new_values['min_amount'] ?? $audit->tier?->min_amount) }}</span>
                        @if ($old !== null && $new !== null && $old !== $new)
                            <span class="text-slate-600"> &middot; {{ $naira($old) }} &rarr; {{ $naira($new) }}</span>
                        @endif
                        <span class="text-slate-500"> &middot; {{ $fmt($audit->created_at) }}@if ($audit->actor) &middot; {{ $audit->actor->name }}@endif</span>
                        @if ($audit->reason)<p class="mt-1 text-slate-600">{{ $audit->reason }}</p>@endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($canManage)
        <dialog id="tier-add" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
            @php $mine = $reopen === 'tier-add'; @endphp
            <form method="POST" action="{{ route('rewards.tiers.store') }}" class="space-y-3 p-5" data-submit-spinner>
                @csrf
                <h2 class="text-lg font-bold text-slate-950">Add a tier</h2>
                <p class="text-sm text-slate-600">The lower bound cannot be changed later. To move a threshold, add a new tier and switch the old one off.</p>
                <label for="tier-add-min" class="block text-sm font-semibold text-slate-800">Sales from (₦, at least 1,000)</label>
                <input id="tier-add-min" type="number" name="min_amount" min="1000" step="1" required value="{{ $mine ? old('min_amount') : '' }}"
                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @if ($mine) @error('min_amount') <p class="text-xs text-red-600">{{ $message }}</p> @enderror @endif
                <label for="tier-add-reward" class="block text-sm font-semibold text-slate-800">Reward (₦, up to {{ $naira($cap) }})</label>
                <input id="tier-add-reward" type="number" name="reward_amount" min="1" max="{{ (int) $cap }}" step="1" required value="{{ $mine ? old('reward_amount') : '' }}"
                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @if ($mine) @error('reward_amount') <p class="text-xs text-red-600">{{ $message }}</p> @enderror @endif
                <label for="tier-add-reason" class="block text-sm font-semibold text-slate-800">Reason</label>
                <textarea id="tier-add-reason" name="reason" rows="3" required minlength="10" maxlength="300"
                          class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $mine ? old('reason') : '' }}</textarea>
                @if ($mine) @error('reason') <p class="text-xs text-red-600">{{ $message }}</p> @enderror @endif
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit" data-loading-text="Adding..." class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Add tier</button>
                </div>
            </form>
        </dialog>

        @foreach ($tiers as $tier)
            @php $mine = $reopen === 'tier-edit-'.$tier->id; @endphp
            <dialog id="tier-edit-{{ $tier->id }}" class="w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('rewards.tiers.update', $tier) }}" class="space-y-3 p-5" data-submit-spinner>
                    @csrf
                    @method('PATCH')
                    <h2 class="text-lg font-bold text-slate-950">Tier from {{ $naira($tier->min_amount) }}</h2>
                    <label for="tier-reward-{{ $tier->id }}" class="block text-sm font-semibold text-slate-800">Reward (₦, up to {{ $naira($cap) }})</label>
                    <input id="tier-reward-{{ $tier->id }}" type="number" name="reward_amount" min="1" max="{{ (int) $cap }}" step="1" required
                           value="{{ $mine ? old('reward_amount') : (int) $tier->reward_amount }}"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                        <input type="checkbox" name="is_active" value="1" @checked($mine ? old('is_active') === '1' : $tier->is_active)>
                        This tier is on
                    </label>
                    @if ($tier->is_active && $activeCount === 1)
                        <label class="flex items-start gap-2 text-sm text-amber-800">
                            <input type="checkbox" name="confirm_none" value="1" class="mt-0.5" @checked($mine && old('confirm_none') === '1')>
                            This is the last tier that is on. If I switch it off, no new rewards will be created.
                        </label>
                    @endif
                    <label for="tier-reason-{{ $tier->id }}" class="block text-sm font-semibold text-slate-800">Reason</label>
                    <textarea id="tier-reason-{{ $tier->id }}" name="reason" rows="3" required minlength="10" maxlength="300"
                              class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $mine ? old('reason') : '' }}</textarea>
                    @if ($mine)
                        @foreach ($fieldNames as $field)
                            @error($field) <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @endforeach
                    @endif
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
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
