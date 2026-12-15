{{-- Quotation lifecycle: status and cancel action --}}
<div class="mx-auto max-w-7xl px-3 pb-4 sm:px-6 sm:pb-8 lg:px-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 bg-gradient-to-r from-indigo-50 via-white to-slate-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-5">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Status</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Manage the commercial lifecycle of this quotation.
                    </p>
                </div>
            </div>

            <span class="inline-flex w-fit shrink-0 items-center rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset
                @if($quotation->status === \App\Models\Quotation::STATUS_DRAFT) bg-amber-50 text-amber-700 ring-amber-200
                @elseif($quotation->status === \App\Models\Quotation::STATUS_SENT) bg-sky-50 text-sky-700 ring-sky-200
                @elseif($quotation->status === \App\Models\Quotation::STATUS_CANCELLED) bg-rose-50 text-rose-700 ring-rose-200
                @else bg-slate-100 text-slate-700 ring-slate-200
                @endif">
                {{ ucfirst($quotation->status) }}
            </span>
        </div>

        @if(in_array($quotation->status, [\App\Models\Quotation::STATUS_DRAFT, \App\Models\Quotation::STATUS_SENT], true))
            @can('cancel', $quotation)
                <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <form method="POST" action="{{ route('quotations.cancel', $quotation) }}" data-submit-spinner class="w-full sm:w-auto">
                        @csrf
                        <button data-loading-text="Cancelling..." type="submit" class="oy-btn oy-btn-danger min-h-10 w-full justify-center sm:w-auto">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 8.5 7 7M15.5 8.5l-7 7"/></svg>
                            Cancel Quotation
                        </button>
                    </form>
                </div>
            @endcan
        @endif
    </section>
</div>