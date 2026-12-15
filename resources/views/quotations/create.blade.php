@extends('layouts.app')

@section('content')
@php
    $fieldBase = 'block w-full rounded-lg border bg-white py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp
<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page header --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('organizations.show', $organization) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to Organization
            </a>

            <div class="mt-3 min-w-0 sm:mt-4">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    New draft
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">New Quotation</h1>
                <p class="mt-1 max-w-2xl text-xs text-slate-300 sm:text-sm">
                    Select the organization's requirements and expected quantities.
                    Current Product Specification prices are used to calculate the initial quotation amounts.
                </p>
            </div>
        </div>
    </section>

    <form
        method="POST"
        action="{{ route('quotations.store') }}"
        class="oy-form space-y-5 sm:space-y-6"
        id="quotation-create-form"
        data-submit-spinner
    >
        @csrf

        <input
            type="hidden"
            name="organization_id"
            value="{{ $organization->id }}"
        >

        {{-- Quotation context --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Context</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        This quotation is being prepared for this organization.
                    </p>
                </div>
            </div>

            <div class="px-4 py-4 sm:px-6 sm:py-5">
                <div class="grid gap-3 sm:grid-cols-2 sm:gap-4">

                    <div>
                        <span class="block text-sm font-semibold text-slate-800">Organization</span>

                        <div class="mt-1.5 flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                            <div class="min-w-0">
                                <div class="break-words text-sm font-semibold text-slate-900">
                                    {{ $organization->name }}
                                </div>

                                <div class="mt-0.5 break-words text-xs text-slate-500">
                                    {{ $organization->organization_code }}
                                </div>
                            </div>
                        </div>

                        <p class="mt-1.5 text-xs text-slate-500">
                            Organization is fixed from the organization account.
                        </p>
                    </div>

                    <div>
                        <label for="quotation-contact" class="block text-sm font-semibold text-sky-800">
                            Organization Contact
                        </label>

                        <select
                            id="quotation-contact"
                            name="contact_id"
                            aria-invalid="{{ $errors->has('contact_id') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('contact_id') ? 'border-red-300' : 'border-slate-300' }} px-3"
                        >
                            <option value="">
                                No specific contact
                            </option>

                            @foreach($contacts as $contact)
                                <option
                                    value="{{ $contact->id }}"
                                    @selected(old('contact_id') == $contact->id)
                                >
                                    {{ trim(implode(' ', array_filter([
                                        $contact->first_name,
                                        $contact->middle_name,
                                        $contact->last_name,
                                    ]))) }}
                                    @if($contact->position)
                                        — {{ $contact->position }}
                                    @endif
                                    @if($contact->is_primary)
                                        — Primary
                                    @endif
                                </option>
                            @endforeach
                        </select>

                        <p class="mt-1.5 text-xs text-slate-500">
                            Select the contact associated with this quotation, if applicable.
                        </p>

                        @error('contact_id')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>
        </section>

        {{-- Product specifications --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Product Specifications</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Select the organization's requirements, enter quantities,
                        and review the estimated amounts using the current specification prices.
                    </p>
                </div>
            </div>

            <div class="px-3 py-3 sm:px-6 sm:py-5">
                @if($productSpecifications->isEmpty())
                    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 sm:p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></span>
                        <p class="min-w-0 pt-0.5">
                            No active Product Specifications are available for this organization.
                            Create a Product Specification before creating a quotation.
                        </p>
                    </div>
                @else
                    {{-- One set of inputs only: the table reflows into stacked cards below md --}}
                    <div class="md:overflow-x-auto md:rounded-xl md:border md:border-slate-200">
                        <table class="block w-full text-left text-sm md:table md:min-w-[760px]">
                            <thead class="hidden bg-gradient-to-r from-slate-50 via-white to-indigo-50 md:table-header-group">
                                <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th scope="col" class="w-12 px-4 py-3">Select</th>
                                    <th scope="col" class="px-4 py-3">Product Specification</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-violet-700">Unit</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-amber-700">Unit Price</th>
                                    <th scope="col" class="w-32 whitespace-nowrap px-4 py-3 text-right text-sky-700">Quantity</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">Estimated Amount</th>
                                </tr>
                            </thead>

                            <tbody class="block space-y-3 md:table-row-group md:space-y-0 md:divide-y md:divide-slate-100 md:bg-white">
                                @foreach($productSpecifications as $specification)
                                    @php
                                        $selected = in_array(
                                            $specification->id,
                                            old('product_specification_ids', []),
                                            true
                                        );

                                        $quantity = old(
                                            "quantities.{$specification->id}"
                                        );
                                    @endphp

                                    <tr
                                        class="quotation-specification-row grid grid-cols-[auto_1fr] items-start gap-x-3 gap-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm transition has-[.quotation-specification-checkbox:checked]:border-indigo-300 has-[.quotation-specification-checkbox:checked]:bg-indigo-50/40 md:table-row md:rounded-none md:border-0 md:p-0 md:shadow-none md:hover:bg-slate-50/70"
                                        data-unit-price="{{ $specification->unit_price }}"
                                    >
                                        <td class="pt-0.5 md:table-cell md:px-4 md:py-3 md:align-top">
                                            <input
                                                type="checkbox"
                                                id="quotation-specification-{{ $specification->id }}"
                                                name="product_specification_ids[]"
                                                value="{{ $specification->id }}"
                                                class="quotation-specification-checkbox h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                @checked($selected)
                                            >
                                        </td>

                                        <td class="min-w-0 md:table-cell md:px-4 md:py-3 md:align-top">
                                            <label
                                                for="quotation-specification-{{ $specification->id }}"
                                                class="block cursor-pointer"
                                            >
                                                <div class="break-words font-semibold text-slate-900">
                                                    {{ $specification->item_name }}
                                                </div>

                                                <div class="mt-1 text-xs text-slate-500 sm:text-sm">
                                                    {{ $specification->product_type }}
                                                </div>

                                                @if($specification->description)
                                                    <div class="mt-1 break-words text-xs text-slate-600 sm:text-sm">
                                                        {{ $specification->description }}
                                                    </div>
                                                @endif
                                            </label>
                                        </td>

                                        <td data-label="Unit" class="col-span-2 flex items-center justify-between gap-3 border-t border-slate-100 pt-2 text-slate-800 before:text-xs before:font-semibold before:text-violet-700 before:content-[attr(data-label)] md:table-cell md:border-0 md:px-4 md:py-3 md:align-top md:before:hidden">
                                            {{ $specification->unit ?: 'piece' }}
                                        </td>

                                        <td data-label="Unit Price" class="col-span-2 flex items-center justify-between gap-3 whitespace-nowrap font-semibold tabular-nums text-amber-800 before:text-xs before:font-semibold before:text-amber-700 before:content-[attr(data-label)] md:table-cell md:px-4 md:py-3 md:text-right md:align-top md:before:hidden">
                                            ₦{{ number_format((float) $specification->unit_price, 2) }}
                                        </td>

                                        <td data-label="Quantity" class="col-span-2 flex items-start justify-between gap-3 before:pt-2.5 before:text-xs before:font-semibold before:text-sky-700 before:content-[attr(data-label)] md:table-cell md:px-4 md:py-3 md:align-top md:before:hidden">
                                            <div class="w-32 md:ml-auto md:w-28">
                                                <input
                                                    id="quantity-{{ $specification->id }}"
                                                    type="number"
                                                    name="quantities[{{ $specification->id }}]"
                                                    value="{{ $quantity }}"
                                                    min="0.01"
                                                    step="0.01"
                                                    inputmode="decimal"
                                                    aria-label="Quantity for {{ $specification->item_name }}"
                                                    aria-invalid="{{ $errors->has("quantities.{$specification->id}") ? 'true' : 'false' }}"
                                                    class="quotation-specification-quantity {{ $fieldBase }} {{ $errors->has("quantities.{$specification->id}") ? 'border-red-300' : 'border-slate-300' }} px-3 text-right tabular-nums"
                                                    placeholder="Qty"
                                                >

                                                @error("quantities.{$specification->id}")
                                                    <p class="mt-1 text-xs text-red-600">
                                                        {{ $message }}
                                                    </p>
                                                @enderror
                                            </div>
                                        </td>

                                        <td data-label="Estimated Amount" class="col-span-2 flex items-center justify-between gap-3 whitespace-nowrap border-t border-slate-100 pt-2 font-bold tabular-nums text-emerald-800 before:text-xs before:font-semibold before:text-emerald-700 before:content-[attr(data-label)] md:table-cell md:border-0 md:px-4 md:py-3 md:text-right md:align-top md:before:hidden">
                                            <span class="quotation-specification-line-total">
                                                ₦0.00
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 sm:p-4">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg></span>
                            <div class="text-sm font-bold text-emerald-900">
                                Estimated Subtotal
                            </div>
                        </div>

                        <div
                            id="quotation-create-estimated-subtotal"
                            class="shrink-0 text-lg font-bold tabular-nums text-emerald-900 sm:text-xl"
                        >
                            ₦0.00
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- Quotation details --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-violet-50 via-white to-cyan-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Details</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        These details belong to the quotation itself. Unit prices will be
                        entered after the draft is created.
                    </p>
                </div>
            </div>

            <div class="px-4 py-4 sm:px-6 sm:py-5">
                <div class="grid gap-3 sm:grid-cols-2 sm:gap-4">

                    <div>
                        <label for="quotation-date" class="block text-sm font-semibold text-violet-800">
                            Quotation Date <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>

                        <input
                            id="quotation-date"
                            type="date"
                            name="quotation_date"
                            value="{{ old('quotation_date', now()->format('Y-m-d')) }}"
                            aria-invalid="{{ $errors->has('quotation_date') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('quotation_date') ? 'border-red-300' : 'border-slate-300' }} px-3"
                            required
                        >

                        @error('quotation_date')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quotation-valid-until" class="block text-sm font-semibold text-amber-800">
                            Valid Until
                        </label>

                        <input
                            id="quotation-valid-until"
                            type="date"
                            name="valid_until"
                            value="{{ old('valid_until') }}"
                            aria-invalid="{{ $errors->has('valid_until') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('valid_until') ? 'border-red-300' : 'border-slate-300' }} px-3"
                        >

                        @error('valid_until')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quotation-delivery-days" class="block text-sm font-semibold text-cyan-800">
                            Expected Delivery Days <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>

                        <input
                            id="quotation-delivery-days"
                            type="number"
                            name="expected_delivery_days"
                            value="{{ old('expected_delivery_days', 30) }}"
                            min="1"
                            max="365"
                            step="1"
                            inputmode="numeric"
                            aria-invalid="{{ $errors->has('expected_delivery_days') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('expected_delivery_days') ? 'border-red-300' : 'border-slate-300' }} px-3"
                            required
                        >

                        <p class="mt-1.5 text-xs text-slate-500">
                            Expected delivery period in calendar days.
                        </p>

                        @error('expected_delivery_days')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quotation-discount" class="block text-sm font-semibold text-rose-800">
                            Discount
                        </label>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                            <input
                                id="quotation-discount"
                                type="number"
                                name="discount"
                                value="{{ old('discount', 0) }}"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                aria-invalid="{{ $errors->has('discount') ? 'true' : 'false' }}"
                                class="{{ $fieldBase }} {{ $errors->has('discount') ? 'border-red-300' : 'border-slate-300' }} pl-8 pr-3"
                            >
                        </div>

                        @error('discount')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quotation-additional-charges" class="block text-sm font-semibold text-emerald-800">
                            Additional Charges
                        </label>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                            <input
                                id="quotation-additional-charges"
                                type="number"
                                name="additional_charges"
                                value="{{ old('additional_charges', 0) }}"
                                min="0"
                                step="0.01"
                                inputmode="decimal"
                                aria-invalid="{{ $errors->has('additional_charges') ? 'true' : 'false' }}"
                                class="{{ $fieldBase }} {{ $errors->has('additional_charges') ? 'border-red-300' : 'border-slate-300' }} pl-8 pr-3"
                            >
                        </div>

                        @error('additional_charges')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <div class="mt-5 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg></span>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-blue-900">
                            Pricing is completed after the draft is created.
                        </div>

                        <p class="mt-1 text-xs text-blue-800 sm:text-sm">
                            The selected requirements and quantities will become quotation
                            items. Staff can then enter the actual quoted unit price for
                            each item on the quotation.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Terms, notes and submit --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="space-y-3 px-4 py-4 sm:space-y-4 sm:px-6 sm:py-5">

                <div>
                    <label for="quotation-terms" class="block text-sm font-semibold text-violet-800">
                        Terms
                    </label>

                    <textarea
                        id="quotation-terms"
                        name="terms"
                        rows="4"
                        aria-invalid="{{ $errors->has('terms') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $fieldBase }} {{ $errors->has('terms') ? 'border-red-300' : 'border-slate-300' }} px-3"
                        placeholder="Quotation terms, payment terms, delivery conditions..."
                    >{{ old('terms') }}</textarea>

                    @error('terms')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="quotation-notes" class="block text-sm font-semibold text-amber-800">
                        Internal Notes
                    </label>

                    <textarea
                        id="quotation-notes"
                        name="notes"
                        rows="4"
                        aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $fieldBase }} {{ $errors->has('notes') ? 'border-red-300' : 'border-slate-300' }} px-3"
                        placeholder="Internal notes for staff..."
                    >{{ old('notes') }}</textarea>

                    @error('notes')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:flex-row sm:justify-end sm:px-6">

                <a
                    href="{{ route('organizations.show', $organization) }}"
                    class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="oy-btn oy-btn-primary min-h-10 w-full justify-center sm:w-auto"
                    data-loading-text="Creating draft..."
                    @disabled($productSpecifications->isEmpty())
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Create Draft Quotation
                </button>

            </div>
        </section>

    </form>
</div>
@endsection