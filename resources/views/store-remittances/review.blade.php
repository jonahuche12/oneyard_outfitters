@extends('layouts.app')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8"
    data-remittance-review
    data-queue-url="{{ route('store-remittances.index') }}"
    data-confirm-url="{{ url('/store-remittances') }}"
    data-reject-url="{{ url('/store-remittances') }}"
>
    {{-- Page hero --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-cyan-300">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/><path d="m16 16 2 2 3-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="break-words text-2xl font-bold tracking-tight sm:text-3xl">Store remittance review</h1>
                        <p class="mt-1 text-xs text-slate-400 sm:text-sm">Review pending remittance submissions from stores.</p>
                    </div>
                </div>

                <button type="button"
                        id="remittance-queue-refresh"
                        class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">
                    Refresh queue
                </button>
            </div>
        </div>
    </section>

    <div id="remittance-queue-feedback"
         class="hidden rounded-lg border px-4 py-3 text-sm"
         role="status" aria-live="polite"></div>

    {{-- Pending submissions --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-amber-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900 sm:text-lg">
                        Pending submissions
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Confirm accurate remittances or reject submissions with a clear reason.
                    </p>
                </div>
            </div>
            <span id="remittance-queue-count"
                  class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                —
            </span>
        </div>

        <div class="p-4 sm:p-6">
            <div id="remittance-review-list" class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                <div class="oy-card p-5 text-sm text-slate-500">
                    Loading pending remittances…
                </div>
            </div>
        </div>
    </section>

    {{-- Review dialog --}}
    <dialog id="remittance-review-dialog"
            aria-labelledby="remittance-review-dialog-title"
            class="m-auto w-[calc(100vw-1.5rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
        <div class="flex max-h-[85dvh] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-5 py-4">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/><path d="m16 16 2 2 3-4"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 id="remittance-review-dialog-title" class="text-base font-bold">
                            Review remittance
                        </h2>
                        <p id="remittance-review-dialog-subtitle" class="mt-1 text-sm text-slate-500">
                            Confirm your decision.
                        </p>
                    </div>
                </div>
                <button type="button"
                        data-close-review-dialog
                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-300"
                        aria-label="Close dialog">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </header>

            <div class="space-y-4 overflow-y-auto p-5">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p id="remittance-review-dialog-store" class="font-semibold text-slate-900">—</p>
                    <p id="remittance-review-dialog-date" class="mt-1 text-sm text-slate-500">—</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
                        <p class="text-xs font-semibold text-emerald-700">Cash</p>
                        <p id="remittance-review-dialog-cash" class="mt-1 break-words font-bold tabular-nums text-emerald-950">₦0.00</p>
                    </div>
                    <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-4">
                        <p class="text-xs font-semibold text-blue-700">Bank</p>
                        <p id="remittance-review-dialog-bank" class="mt-1 break-words font-bold tabular-nums text-blue-950">₦0.00</p>
                    </div>
                </div>

                <div id="remittance-review-dialog-confirm-copy"
                     class="hidden rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-3 text-sm text-emerald-800">
                    You are about to confirm this remittance. Make sure the submitted amounts and supporting details have been checked.
                </div>

                <div id="remittance-review-dialog-reject-copy"
                     class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-3 text-sm text-red-800">
                    You are about to reject this remittance. A clear reason is required and will be recorded with the decision.
                </div>

                <div id="remittance-review-reason-wrap">
                    <label for="remittance-review-dialog-reason" class="oy-label">
                        Review note
                    </label>
                    <textarea id="remittance-review-dialog-reason"
                              rows="3"
                              maxlength="1000"
                              class="oy-textarea mt-1"
                              placeholder="Optional note when confirming. Required when rejecting."></textarea>
                    <p id="remittance-review-reason-hint" class="oy-form-hint">
                        Rejection reasons must contain at least 10 characters.
                    </p>
                </div>

                <div id="remittance-review-dialog-feedback"
                     class="hidden rounded-lg border px-3 py-2 text-sm"
                     role="alert" aria-live="assertive"></div>
            </div>

            <footer class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:justify-end">
                <button type="button"
                        data-close-review-dialog
                        class="oy-btn oy-btn-secondary w-full sm:w-auto">
                    Cancel
                </button>
                <button type="button"
                        id="remittance-review-dialog-confirm"
                        class="oy-btn w-full sm:w-auto">
                    Confirm decision
                </button>
            </footer>
        </div>
    </dialog>
</div>
@endsection