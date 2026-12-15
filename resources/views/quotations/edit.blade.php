@extends('layouts.app')

@section('content')
@php
    $fieldBase = 'block w-full rounded-lg border bg-white py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
    $lockedBase = 'block w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2.5 text-sm text-slate-600 shadow-sm';
@endphp
<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page header --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('quotations.show', $quotation) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to Quotation
            </a>

            <div class="mt-3 min-w-0 sm:mt-4">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                    Editing
                </span>
                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Edit {{ $quotation->quotation_number }}</h1>
                <p class="mt-1 max-w-2xl text-xs text-slate-300 sm:text-sm">
                    Update the draft quotation header. Quotation items remain managed from the quotation record.
                </p>
            </div>
        </div>
    </section>

    <form
        method="POST"
        action="{{ route('quotations.update', $quotation) }}" data-submit-spinner
        class="oy-form"
    >
        @csrf
        @method('PUT')

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Details</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Quotation number and organization are immutable after creation.
                    </p>
                </div>
            </div>

            <div class="px-4 py-4 sm:px-6 sm:py-5">
                <div class="grid gap-3 sm:grid-cols-2 sm:gap-4">

                    <div>
                        <label for="quotation-number-locked" class="flex items-center gap-1.5 text-sm font-semibold text-slate-600">
                            <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            Quotation Number
                        </label>

                        <input
                            id="quotation-number-locked"
                            type="text"
                            value="{{ $quotation->quotation_number }}"
                            class="mt-1.5 {{ $lockedBase }}"
                            disabled
                        >
                    </div>

                    <div>
                        <label for="quotation-organization-locked" class="flex items-center gap-1.5 text-sm font-semibold text-slate-600">
                            <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            Organization
                        </label>

                        <input
                            id="quotation-organization-locked"
                            type="text"
                            value="{{ $quotation->organization->name }} — {{ $quotation->organization->organization_code }}"
                            class="mt-1.5 {{ $lockedBase }}"
                            disabled
                        >
                    </div>

                    <div>
                        <label for="quotation-date" class="block text-sm font-semibold text-violet-800">
                            Quotation Date <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>

                        <input
                            id="quotation-date"
                            type="date"
                            name="quotation_date"
                            value="{{ old('quotation_date', $quotation->quotation_date->format('Y-m-d')) }}"
                            aria-invalid="{{ $errors->has('quotation_date') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('quotation_date') ? 'border-red-300' : 'border-slate-300' }} px-3"
                            required
                        >

                        @error('quotation_date')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quotation-valid-until" class="block text-sm font-semibold text-amber-800">Valid Until</label>

                        <input
                            id="quotation-valid-until"
                            type="date"
                            name="valid_until"
                            value="{{ old('valid_until', $quotation->valid_until?->format('Y-m-d')) }}"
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
                            value="{{ old('expected_delivery_days', $quotation->expected_delivery_days) }}"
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
                        <label for="quotation-discount" class="block text-sm font-semibold text-rose-800">Discount</label>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                            <input
                                id="quotation-discount"
                                type="number"
                                name="discount"
                                value="{{ old('discount', $quotation->discount) }}"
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
                        <label for="quotation-additional-charges" class="block text-sm font-semibold text-emerald-800">Additional Charges</label>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                            <input
                                id="quotation-additional-charges"
                                type="number"
                                name="additional_charges"
                                value="{{ old('additional_charges', $quotation->additional_charges) }}"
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

                    <div class="sm:col-span-2">
                        <label for="quotation-terms" class="block text-sm font-semibold text-violet-800">Terms</label>

                        <textarea
                            id="quotation-terms"
                            name="terms"
                            rows="4"
                            aria-invalid="{{ $errors->has('terms') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('terms') ? 'border-red-300' : 'border-slate-300' }} px-3"
                        >{{ old('terms', $quotation->terms) }}</textarea>

                        @error('terms')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="quotation-notes" class="block text-sm font-semibold text-amber-800">Internal Notes</label>

                        <textarea
                            id="quotation-notes"
                            name="notes"
                            rows="4"
                            aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
                            class="mt-1.5 {{ $fieldBase }} {{ $errors->has('notes') ? 'border-red-300' : 'border-slate-300' }} px-3"
                        >{{ old('notes', $quotation->notes) }}</textarea>

                        @error('notes')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('quotations.show', $quotation) }}" class="oy-btn oy-btn-secondary min-h-10 w-full justify-center sm:w-auto">
                    Cancel
                </a>

                <button data-loading-text="Saving..." type="submit" class="oy-btn oy-btn-primary min-h-10 w-full justify-center sm:w-auto">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    Save Changes
                </button>
            </div>

        </section>
    </form>

</div>
@endsection