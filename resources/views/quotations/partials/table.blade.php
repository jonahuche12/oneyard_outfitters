<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    {{-- Read by resources/js/ajax-list.js to keep the header count in sync. --}}
    <div data-list-total="{{ $quotations->total() }}" hidden></div>

    {{-- Section header --}}
    <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-6 sm:py-5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
        </span>
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Records</h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                Follow each commercial offer from draft to customer response.
            </p>
        </div>
        <span class="ml-auto shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">
            {{ $quotations->total() }} {{ \Illuminate\Support\Str::plural('record', $quotations->total()) }}
        </span>
    </div>

    @if ($quotations->isEmpty())

        {{-- Empty state --}}
        <div class="p-4 sm:p-6">
            <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <p class="mt-3 text-sm font-bold text-slate-700">No quotations found.</p>

                @if ($search !== '' || $status)
                    <p class="mt-1 text-xs text-slate-500">
                        Try another search or clear the current filters.
                    </p>

                    <button
                        type="button"
                        data-list-clear
                        class="mt-4 inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-4 text-xs font-semibold text-slate-800 transition hover:bg-slate-200 focus:outline-none focus:ring-2 focus:ring-slate-300"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        Clear search
                    </button>
                @else
                    <p class="mt-1 text-xs text-slate-500">
                        Open an organization account and choose Create Quotation to prepare the first one.
                    </p>

                    @can('viewAny', App\Models\Organization::class)
                        <a
                            href="{{ route('organizations.index') }}"
                            class="oy-btn oy-btn-primary mt-4 min-h-10 justify-center"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                            Open Organizations
                        </a>
                    @endcan
                @endif
            </div>
        </div>

    @else

        {{-- One set of rows: stacked cards below md, a table from md --}}
        <div class="bg-slate-50/50 p-3 md:overflow-x-auto md:bg-white md:p-0">
            <table class="block w-full text-left text-sm md:table">
                <thead class="hidden bg-gradient-to-r from-slate-50 via-white to-indigo-50 md:table-header-group">
                    <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Quotation</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Organization</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-sky-700">Contact</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-violet-700">Date</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-cyan-700">Delivery</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3">Status</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">Total</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="block space-y-3 md:table-row-group md:space-y-0 md:divide-y md:divide-slate-100 md:bg-white">
                    @foreach ($quotations as $quotation)
                        <tr
                            data-quotation-row="{{ $quotation->id }}"
                            class="grid grid-cols-2 items-start gap-x-3 gap-y-2.5 rounded-xl border border-slate-200 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:p-0 md:shadow-none md:hover:bg-slate-50/70"
                        >
                            {{-- Quotation --}}
                            <td class="order-1 min-w-0 md:table-cell md:px-4 md:py-3 md:align-top">
                                <div class="break-words text-sm font-bold text-slate-900">{{ $quotation->quotation_number }}</div>
                                <div class="mt-0.5 text-xs text-slate-500">
                                    {{ $quotation->items_count }}
                                    {{ \Illuminate\Support\Str::plural('item', $quotation->items_count) }}
                                </div>
                            </td>

                            {{-- Status --}}
                            <td class="order-2 justify-self-end whitespace-nowrap md:table-cell md:justify-self-auto md:px-4 md:py-3 md:align-top">
                                @include('quotations.partials.status-badge', [
                                    'quotationStatus' => $quotation->status,
                                ])
                            </td>

                            {{-- Organization --}}
                            <td class="order-3 col-span-2 min-w-0 border-t border-slate-100 pt-2.5 md:table-cell md:border-0 md:px-4 md:py-3 md:align-top">
                                @if ($quotation->organization)
                                    @can('view', $quotation->organization)
                                        <a
                                            href="{{ route('organizations.show', $quotation->organization) }}"
                                            class="break-words text-sm font-semibold text-indigo-700 hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-300"
                                        >
                                            {{ $quotation->organization->name }}
                                        </a>
                                    @else
                                        <span class="break-words text-sm font-semibold text-slate-900">{{ $quotation->organization->name }}</span>
                                    @endcan

                                    <div class="mt-1">
                                        <span class="inline-flex rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-600">{{ $quotation->organization->organization_code }}</span>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-500">Organization removed</span>
                                @endif
                            </td>

                            {{-- Contact --}}
                            <td data-label="Contact" class="order-4 min-w-0 rounded-lg border border-sky-100 bg-sky-50/70 p-2.5 before:mb-1 before:block before:text-xs before:font-semibold before:text-sky-700 before:content-[attr(data-label)] md:table-cell md:rounded-none md:border-0 md:bg-transparent md:px-4 md:py-3 md:align-top md:before:hidden">
                                @if ($quotation->contact)
                                    <span class="break-words text-sm font-semibold text-sky-900 md:font-medium md:text-slate-800">{{ trim($quotation->contact->first_name . ' ' . $quotation->contact->last_name) }}</span>
                                @else
                                    <span class="text-sm text-slate-500">—</span>
                                @endif
                            </td>

                            {{-- Date --}}
                            <td data-label="Date" class="order-5 min-w-0 rounded-lg border border-violet-100 bg-violet-50/70 p-2.5 before:mb-1 before:block before:text-xs before:font-semibold before:text-violet-700 before:content-[attr(data-label)] md:table-cell md:whitespace-nowrap md:rounded-none md:border-0 md:bg-transparent md:px-4 md:py-3 md:align-top md:before:hidden">
                                <div class="text-sm font-semibold text-violet-900 md:font-medium md:text-slate-800">{{ $quotation->quotation_date?->format('d M Y') ?? '—' }}</div>

                                @if ($quotation->valid_until)
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        Valid until {{ $quotation->valid_until->format('d M Y') }}
                                    </div>
                                @endif
                            </td>

                            {{-- Delivery --}}
                            <td data-label="Delivery" class="order-6 min-w-0 rounded-lg border border-cyan-100 bg-cyan-50/70 p-2.5 before:mb-1 before:block before:text-xs before:font-semibold before:text-cyan-700 before:content-[attr(data-label)] md:table-cell md:whitespace-nowrap md:rounded-none md:border-0 md:bg-transparent md:px-4 md:py-3 md:align-top md:before:hidden">
                                <span class="text-sm font-semibold text-cyan-900 md:font-medium md:text-slate-800">{{ $quotation->expected_delivery_days }} days</span>
                            </td>

                            {{-- Total --}}
                            <td data-label="Total" class="order-7 min-w-0 rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5 before:mb-1 before:block before:text-xs before:font-semibold before:text-emerald-700 before:content-[attr(data-label)] md:table-cell md:whitespace-nowrap md:rounded-none md:border-0 md:bg-transparent md:px-4 md:py-3 md:text-right md:align-top md:before:hidden">
                                <span class="text-sm font-bold tabular-nums text-emerald-900 md:text-emerald-800">₦{{ number_format((float) $quotation->total, 2) }}</span>
                            </td>

                            {{-- Actions --}}
                            <td class="order-8 col-span-2 md:table-cell md:px-4 md:py-3 md:align-top">
                                <div class="flex justify-end">
                                    @can('view', $quotation)
                                        <a
                                            href="{{ route('quotations.show', $quotation) }}"
                                            class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-300 md:w-auto"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            View
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @endif

    @if ($quotations->hasPages())
        <div class="border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:px-6">
            {{ $quotations->links() }}
        </div>
    @endif

</section>