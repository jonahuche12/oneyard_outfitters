@if($organizationQuotations->isEmpty())
    <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-8 text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg></span>
        <p class="mt-3 text-sm font-bold text-slate-700">No quotations yet</p>
        <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
            No quotations have been generated for this organization yet.
        </p>
    </div>
@else
    {{-- Mobile cards --}}
    <div class="space-y-3 md:hidden">
        @foreach($organizationQuotations as $quotation)
            <article class="overflow-hidden rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <h4 class="min-w-0 break-words text-sm font-bold text-slate-900">
                        {{ $quotation->quotation_number }}
                    </h4>

                    <span class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">
                        {{ ucfirst($quotation->status) }}
                    </span>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Date</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ optional($quotation->quotation_date)->format('d M Y') }}</p>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Valid until</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $quotation->valid_until
                                ? $quotation->valid_until->format('d M Y')
                                : '—' }}
                        </p>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Total</p>
                        <p class="mt-0.5 text-base font-bold tabular-nums text-emerald-950">
                            ₦{{ number_format((float) $quotation->total, 2) }}
                        </p>
                    </div>

                    @can('view', $quotation)
                        <a
                            href="{{ route('quotations.show', $quotation) }}"
                            class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-4 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            View
                        </a>
                    @endcan
                </div>
            </article>
        @endforeach
    </div>

    {{-- Tablet and desktop table --}}
    <div class="hidden overflow-x-auto rounded-lg border border-slate-200 md:block">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <th scope="col" class="whitespace-nowrap px-4 py-3">Quotation</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-3">Date</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-3">Valid Until</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Total</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Action</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100 bg-white">
                @foreach($organizationQuotations as $quotation)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-semibold text-slate-900">
                            {{ $quotation->quotation_number }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                            {{ optional($quotation->quotation_date)->format('d M Y') }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                            {{ $quotation->valid_until
                                ? $quotation->valid_until->format('d M Y')
                                : '—' }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">
                                {{ ucfirst($quotation->status) }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-900">
                            ₦{{ number_format((float) $quotation->total, 2) }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            @can('view', $quotation)
                                <a
                                    href="{{ route('quotations.show', $quotation) }}"
                                    class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($organizationQuotations->hasPages())
        <div class="mt-4 border-t border-slate-100 pt-4">
            {{ $organizationQuotations->links() }}
        </div>
    @endif
@endif