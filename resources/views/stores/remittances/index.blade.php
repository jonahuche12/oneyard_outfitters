@extends('layouts.app')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8"
    data-store-remittances
    data-history-url="{{ route('stores.remittances.index', $store) }}"
    data-submit-url="{{ route('stores.remittances.store', $store) }}"
>
    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('stores.show', $store) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/60 sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                {{ $store->name }}
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-cyan-300">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Store remittances</h1>
                        <p class="mt-1 text-xs text-slate-400 sm:text-sm">Submit and track remittances against closed cash days.</p>
                    </div>
                </div>

                <a href="{{ route('stores.show', $store) }}"
                   class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 text-sm font-semibold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:w-auto">
                    <svg class="h-4 w-4 text-indigo-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                    Back to store
                </a>
            </div>
        </div>
    </section>

    {{-- Submit a remittance --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-white to-blue-50 px-4 py-4 sm:px-6">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Submit a remittance</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                    Select a closed business day. Cash and bank amounts are checked independently against that day's closing balances.
                </p>
            </div>
        </div>

        <div class="space-y-4 p-4 sm:p-6">
            <div id="remittance-page-feedback"
                 class="hidden rounded-lg border px-4 py-3 text-sm"
                 role="status" aria-live="polite"></div>

            {{-- Three-step guide --}}
            <ol class="grid gap-2.5 sm:grid-cols-3 sm:gap-3">
                <li class="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18"/></svg>
                    </span>
                    <span class="text-xs font-semibold text-slate-800 sm:text-sm"><span class="text-indigo-700">1.</span> Choose a closed day</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                    </span>
                    <span class="text-xs font-semibold text-slate-800 sm:text-sm"><span class="text-emerald-700">2.</span> Enter cash and bank amounts</span>
                </li>
                <li class="flex items-center gap-3 rounded-xl border border-amber-100 bg-amber-50/60 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    </span>
                    <span class="text-xs font-semibold text-slate-800 sm:text-sm"><span class="text-amber-700">3.</span> Review before submitting</span>
                </li>
            </ol>

            <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500 sm:text-sm">Choose a closed day, enter the cash and bank amounts, then review before submitting.</p>
                <button type="button" data-open-remittance-form class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Submit a remittance</button>
            </div>
        </div>

        <dialog id="remittance-form-dialog"
                aria-labelledby="remittance-form-dialog-title"
                class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
        <div class="p-4 sm:p-6">
            <div class="mb-4 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </span>
                <h3 id="remittance-form-dialog-title" class="text-base font-bold text-slate-900 sm:text-lg">Submit a remittance</h3>
            </div>
            <div id="remittance-form-feedback"
                 class="mb-4 hidden rounded-lg border px-4 py-3 text-sm"
                 role="status" aria-live="polite"></div>

            <form id="store-remittance-form" class="oy-form space-y-5">
                @csrf

                {{-- Business day --}}
                <div class="rounded-xl border border-indigo-100 bg-indigo-50/50 p-3 sm:p-4">
                    <label for="remittance-daily-record" class="flex items-center gap-1.5 text-sm font-semibold text-indigo-800">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18"/></svg>
                        <span>Closed business day <span class="oy-form-required">*</span></span>
                    </label>
                    <select id="remittance-daily-record"
                            name="store_daily_cash_record_id"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="">Select a closed day</option>
                        @forelse ($dailyCashRecords as $record)
                            @php
                                $counted = $record->remittances
                                    ->whereIn('status', ['pending', 'confirmed']);

                                $remittedCash = (float) $counted->sum('amount_cash');
                                $remittedBank = (float) $counted->sum('amount_bank');

                                $remainingCash = max(0, (float) $record->closing_cash - $remittedCash);
                                $remainingBank = max(0, (float) $record->closing_bank - $remittedBank);
                            @endphp
                            <option value="{{ $record->id }}">
                                {{ $record->business_date }}
                                — Cash remaining: ₦{{ number_format($remainingCash, 2) }}
                                — Bank remaining: ₦{{ number_format($remainingBank, 2) }}
                            </option>
                        @empty
                            <option value="" disabled>No closed cash days available</option>
                        @endforelse
                    </select>
                    <p class="mt-1.5 flex items-start gap-1.5 text-xs text-slate-500">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <span>Only closed business days can receive remittance submissions.</span>
                    </p>
                </div>

                {{-- Amounts --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/50 p-3 sm:p-4">
                        <label for="remittance-cash" class="flex items-center gap-1.5 text-sm font-semibold text-emerald-800">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                            Cash amount (₦)
                        </label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500" aria-hidden="true">₦</span>
                            <input id="remittance-cash"
                                   name="amount_cash"
                                   type="number"
                                   min="0"
                                   step="0.01"
                                   value="0"
                                   inputmode="decimal"
                                   required
                                   class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-8 pr-3 text-sm tabular-nums text-slate-900 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 sm:p-4">
                        <label for="remittance-bank" class="flex items-center gap-1.5 text-sm font-semibold text-blue-800">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                            Bank amount (₦)
                        </label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500" aria-hidden="true">₦</span>
                            <input id="remittance-bank"
                                   name="amount_bank"
                                   type="number"
                                   min="0"
                                   step="0.01"
                                   value="0"
                                   inputmode="decimal"
                                   required
                                   class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-8 pr-3 text-sm tabular-nums text-slate-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        </div>
                    </div>
                </div>

                {{-- Details --}}
                <div class="space-y-4">
                    <div>
                        <label for="remittance-method" class="block text-sm font-semibold text-slate-800">
                            Remittance method <span class="oy-form-required">*</span>
                        </label>
                        <select id="remittance-method" name="method" required
                                class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            <option value="cash_handover">Cash handover</option>
                            <option value="bank_transfer">Bank transfer</option>
                            <option value="bank_deposit">Bank deposit</option>
                        </select>
                    </div>

                    <div>
                        <label for="remittance-reference" class="block text-sm font-semibold text-slate-800">Reference (optional)</label>
                        <input id="remittance-reference"
                               name="reference"
                               maxlength="100"
                               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                               placeholder="Transfer or deposit reference">
                    </div>

                    <div>
                        <label for="remittance-note" class="block text-sm font-semibold text-slate-800">Note (optional)</label>
                        <textarea id="remittance-note"
                                  name="note"
                                  rows="3"
                                  maxlength="1000"
                                  class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                                  placeholder="Add any useful details about this remittance"></textarea>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" data-close-remittance-form class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                    <button type="submit"
                            id="remittance-submit-button"
                            class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                        Review remittance
                    </button>
                </div>
            </form>
        </div>
        </dialog>
    </section>

    {{-- Remittance history --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-indigo-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Remittance history</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Pending, confirmed and rejected submissions.
                    </p>
                </div>
            </div>
            <button type="button"
                    id="remittance-history-refresh"
                    class="oy-btn oy-btn-secondary oy-btn-sm w-full justify-center sm:w-auto">
                Refresh history
            </button>
        </div>

        <div class="px-4 pt-4 sm:px-6">
            <div id="remittance-history-feedback"
                 class="hidden rounded-lg border px-4 py-3 text-sm"
                 role="status" aria-live="polite"></div>
        </div>

        <div class="p-4 sm:p-6">
            <div id="remittance-history-mobile" class="space-y-3 md:hidden">
                <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center text-sm font-medium text-slate-500">
                    Loading remittance history…
                </div>
            </div>

            <div class="hidden overflow-x-auto rounded-lg border border-slate-200 md:block">
                <table class="oy-table w-full min-w-[48rem] text-left text-sm">
                    <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                        <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Business date</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">Cash</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-blue-700">Bank</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Reference</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3">Review note</th>
                        </tr>
                    </thead>
                    <tbody id="remittance-history-body" class="divide-y divide-slate-100 bg-white">
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Loading remittance history…
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Submission confirmation dialog --}}
    <dialog id="remittance-submit-dialog"
            aria-labelledby="remittance-submit-dialog-title"
            class="m-auto w-[calc(100vw-1.5rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
        <div class="flex max-h-[85dvh] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/><path d="m16 16 2 2 3-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 id="remittance-submit-dialog-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                            Confirm remittance submission
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                            Check the details before submitting.
                        </p>
                    </div>
                </div>
                <button type="button"
                        data-close-remittance-dialog
                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-300"
                        aria-label="Close dialog">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </header>

            <div class="space-y-4 overflow-y-auto p-4 sm:p-6">
                <div class="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Business day</p>
                        <p id="remittance-dialog-date" class="mt-0.5 break-words text-sm font-semibold text-slate-900">—</p>
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-3 shadow-sm sm:p-4">
                        <dt class="flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6H15a3 3 0 0 1 0 6H7"/></svg>
                            Cash amount
                        </dt>
                        <dd id="remittance-dialog-cash" class="mt-1.5 break-words text-lg font-bold tabular-nums tracking-tight text-emerald-950">₦0.00</dd>
                    </div>
                    <div class="rounded-xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-3 shadow-sm sm:p-4">
                        <dt class="flex items-center gap-1.5 text-xs font-bold text-blue-700">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                            Bank amount
                        </dt>
                        <dd id="remittance-dialog-bank" class="mt-1.5 break-words text-lg font-bold tabular-nums tracking-tight text-blue-950">₦0.00</dd>
                    </div>
                </dl>

                <div class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-3 text-sm sm:p-4">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Method</span>
                        <span id="remittance-dialog-method" class="text-right font-medium text-slate-900">—</span>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-slate-100 pt-2.5">
                        <span class="text-slate-500">Reference</span>
                        <span id="remittance-dialog-reference" class="max-w-[65%] break-words text-right font-medium text-slate-900">—</span>
                    </div>
                    <div class="border-t border-slate-100 pt-2.5">
                        <p class="text-slate-500">Note</p>
                        <p id="remittance-dialog-note" class="mt-1 whitespace-pre-wrap break-words font-medium text-slate-900">—</p>
                    </div>
                </div>

                <p class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-800">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/></svg>
                    <span>Confirm that these amounts and details are correct before proceeding.</span>
                </p>
                <div id="remittance-dialog-feedback"
                     class="hidden rounded-lg border px-3 py-2 text-sm"
                     role="alert" aria-live="assertive"></div>
            </div>

            <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-4 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="button"
                        data-close-remittance-dialog
                        class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">
                    Go back
                </button>
                <button type="button"
                        id="remittance-dialog-confirm"
                        class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                    Confirm and submit
                </button>
            </footer>
        </div>
    </dialog>
</div>
@endsection