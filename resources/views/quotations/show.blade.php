@extends('layouts.app')

@section('content')
@php
    $fieldBase = 'block w-full rounded-lg border bg-white py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp
<div
    class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8"
    id="quotation-show-page"
    data-organization-id="{{ $quotation->organization_id }}"
    data-options-url="{{ url('/quotations/organization-options') }}"
>

    {{-- Quotation identity and primary actions --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('quotations.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                All Quotations
            </a>

            <div class="mt-3 flex flex-col gap-4 sm:mt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                            Quotation
                        </span>

                        @if($quotation->status === 'accepted')
                            <span class="rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold text-emerald-300 sm:text-xs">Accepted</span>
                        @elseif(in_array($quotation->status, ['rejected', 'cancelled'], true))
                            <span class="rounded-full bg-rose-400/15 px-2.5 py-1 text-[10px] font-bold text-rose-300 sm:text-xs">{{ ucfirst($quotation->status) }}</span>
                        @elseif($quotation->status === 'sent')
                            <span class="rounded-full bg-sky-400/15 px-2.5 py-1 text-[10px] font-bold text-sky-300 sm:text-xs">Sent</span>
                        @elseif($quotation->status === 'expired')
                            <span class="rounded-full bg-amber-400/15 px-2.5 py-1 text-[10px] font-bold text-amber-300 sm:text-xs">Expired</span>
                        @else
                            <span class="rounded-full bg-amber-400/15 px-2.5 py-1 text-[10px] font-bold text-amber-300 sm:text-xs">Draft</span>
                        @endif
                    </div>

                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $quotation->quotation_number }}</h1>

                    <p class="mt-1 break-words text-xs text-slate-300 sm:text-sm">
                        {{ $quotation->organization->name }}
                        · {{ $quotation->quotation_date->format('d M Y') }}
                    </p>
                </div>

                @can('update', $quotation)
                    <div class="w-full sm:w-auto">
                        <a href="{{ route('quotations.edit', $quotation) }}" class="group flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-center text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/60 sm:w-auto">
                            <svg class="h-5 w-5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                            <span>Edit Quotation</span>
                        </a>
                    </div>
                @endcan
            </div>
        </div>
    </section>

    {{-- Details and commercial summary --}}
    <div class="grid items-start gap-5 sm:gap-6 lg:grid-cols-3">

        {{-- Commercial summary (first on mobile so the money is visible immediately) --}}
        <section class="order-1 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:order-2">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-blue-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h10M7 14h5"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Commercial Summary</h2>
            </div>

            <div class="px-4 py-4 sm:px-6 sm:py-5">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Subtotal</dt>
                        <dd class="font-semibold tabular-nums text-slate-900">
                            ₦{{ number_format((float) $quotation->subtotal, 2) }}
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-rose-700">Discount</dt>
                        <dd class="font-semibold tabular-nums text-rose-800">
                            ₦{{ number_format((float) $quotation->discount, 2) }}
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Additional Charges</dt>
                        <dd class="font-semibold tabular-nums text-slate-900">
                            ₦{{ number_format((float) $quotation->additional_charges, 2) }}
                        </dd>
                    </div>

                    <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-3 sm:p-4">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="font-bold text-indigo-900">Total</dt>
                            <dd class="text-lg font-bold tabular-nums text-indigo-900">
                                ₦{{ number_format((float) $quotation->total, 2) }}
                            </dd>
                        </div>
                    </div>
                </dl>
            </div>
        </section>

        {{-- Quotation details --}}
        <section class="order-2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:order-1 lg:col-span-2">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-cyan-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Details</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">The commercial offer captured at this point in time.</p>
                </div>
            </div>

            <dl class="grid gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5">
                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Organization</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            {{ $quotation->organization->name }}
                        </dd>
                        <dd class="mt-1 inline-flex rounded-md bg-white px-1.5 py-0.5 font-mono text-xs text-slate-600 ring-1 ring-inset ring-indigo-100">
                            {{ $quotation->organization->organization_code }}
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Contact</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            @if($quotation->contact)
                                {{ $quotation->contact->first_name }}
                                {{ $quotation->contact->last_name }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-violet-100 bg-violet-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-violet-700">Quotation Date</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            {{ $quotation->quotation_date->format('d M Y') }}
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Valid Until</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            {{ $quotation->valid_until?->format('d M Y') ?? '—' }}
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-cyan-100 bg-cyan-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-cyan-700">Expected Delivery</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            {{ $quotation->expected_delivery_days }} calendar days
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Created By</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            {{ $quotation->createdBy?->name ?? 'Staff member removed' }}
                        </dd>
                    </div>
                </div>

                <div class="flex min-w-0 items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 sm:p-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Items</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-900">
                            {{ $quotation->items->count() }}
                        </dd>
                    </div>
                </div>
            </dl>
        </section>

    </div>

    {{-- Send quotation --}}
    @can('update', $quotation)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-sky-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Send Quotation</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Send this quotation to one or more active contacts belonging to this organization.
                    </p>
                </div>
            </div>

            <div class="px-4 py-4 sm:px-6 sm:py-5">
                <form
                    method="POST"
                    action="{{ route('quotations.send-to-contacts', $quotation) }}" data-submit-spinner data-send-contacts-form
                    class="space-y-4"
                >
                    @csrf

                    @php
                        $organizationContacts = $quotation->organization
                            ->contacts()
                            ->where('is_active', true)
                            ->orderByDesc('is_primary')
                            ->orderBy('last_name')
                            ->orderBy('first_name')
                            ->get();
                    @endphp

                    @if($organizationContacts->isEmpty())
                        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 sm:p-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></span>
                            <p class="min-w-0 pt-1.5">This organization has no active contacts available for quotation delivery.</p>
                        </div>
                    @else
                        <div class="grid gap-2.5 sm:grid-cols-2 sm:gap-3">
                            @foreach($organizationContacts as $contact)
                                <label class="flex items-start gap-3 rounded-xl border p-3 transition has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 sm:p-4 {{ blank($contact->email) ? 'cursor-not-allowed border-slate-200 bg-slate-50 opacity-60' : 'cursor-pointer border-slate-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/40' }}">
                                    <input
                                        type="checkbox"
                                        name="contact_ids[]"
                                        data-send-contact
                                        @disabled(blank($contact->email))
                                        value="{{ $contact->id }}"
                                        class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        @checked(in_array(
                                            $contact->id,
                                            old('contact_ids', []),
                                            true
                                        ))
                                    >

                                    <span class="min-w-0">
                                        <span class="block break-words text-sm font-semibold text-slate-900">
                                            {{ $contact->first_name }}
                                            {{ $contact->middle_name }}
                                            {{ $contact->last_name }}
                                        </span>

                                        <span class="mt-0.5 block break-all text-xs text-slate-500 sm:text-sm">
                                            {{ $contact->email ?: 'No email address' }}
                                        </span>

                                        @if($contact->is_primary)
                                            <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3Z"/></svg>
                                                Primary Contact
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('contact_ids')
                            <p class="text-xs text-red-600 sm:text-sm">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p data-send-hint class="text-xs text-slate-500 sm:text-sm">Select at least one contact to send.</p>
                            <button data-send-submit @disabled(empty(old('contact_ids'))) data-loading-text="Sending..." type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/></svg>
                                Send Quotation
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </section>
    @endcan

    {{-- Quotation items --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 px-4 py-4 sm:px-6 sm:py-5">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Quotation Items</h2>
                <span class="ml-auto shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $quotation->items->count() }} {{ \Illuminate\Support\Str::plural('item', $quotation->items->count()) }}</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 sm:text-sm">
                These values are snapshots of the commercial offer and do not change when the underlying Product Specification changes.
            </p>
        </div>

        <div class="px-3 py-3 sm:px-6 sm:py-5">

            @if($quotation->items->isEmpty())

                <div class="rounded-xl border border-dashed border-amber-200 bg-amber-50/40 px-4 py-8 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 7.5 9-4.5 9 4.5v9L12 21l-9-4.5v-9Z"/><path d="m3.5 7.7 8.5 4.5 8.5-4.5M12 12.2V21"/></svg></span>
                    <p class="mt-3 text-sm font-bold text-slate-700">No quotation items</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Add the products or services included in this commercial offer.
                    </p>
                </div>

            @else

                {{-- Mobile item cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach($quotation->items as $item)
                        <article class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <h3 class="break-words text-sm font-semibold text-slate-900">{{ $item->item_name }}</h3>

                            @if($item->description)
                                <p class="mt-1 whitespace-pre-line break-words text-xs text-slate-500">{{ $item->description }}</p>
                            @endif

                            <div class="mt-3 grid grid-cols-2 gap-2.5">
                                <div class="rounded-lg border border-sky-100 bg-sky-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-sky-700">Quantity</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-sky-900">{{ number_format((float) $item->quantity, 2) }}</p>
                                </div>
                                <div class="rounded-lg border border-violet-100 bg-violet-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-violet-700">Unit</p>
                                    <p class="mt-1 break-words text-sm font-bold text-violet-900">{{ $item->unit }}</p>
                                </div>
                                <div class="rounded-lg border border-amber-100 bg-amber-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-amber-700">Unit Price</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-amber-900">₦{{ number_format((float) $item->unit_price, 2) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-2.5">
                                    <p class="text-xs font-semibold text-emerald-700">Line Total</p>
                                    <p class="mt-1 text-sm font-bold tabular-nums text-emerald-900">₦{{ number_format((float) $item->line_total, 2) }}</p>
                                </div>
                            </div>

                            @can('update', $quotation)
                                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                                    <button type="button" data-open-dialog="quotation-item-edit-{{ $item->id }}" class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('quotation-items.destroy', [$quotation, $item]) }}"
                                        class="min-w-0"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-2.5 text-xs font-semibold text-rose-800 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Remove
                                        </button>
                                    </form>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>

                {{-- Tablet and desktop items table --}}
                <div class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                            <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th scope="col" class="px-4 py-3">Item</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-sky-700">Quantity</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-violet-700">Unit</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-amber-700">Unit Price</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right text-emerald-700">Line Total</th>
                                @can('update', $quotation)
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Actions</th>
                                @endcan
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($quotation->items as $item)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-semibold text-slate-900">{{ $item->item_name }}</div>

                                        @if($item->description)
                                            <div class="mt-1 max-w-xl whitespace-pre-line break-words text-xs text-slate-500">{{ $item->description }}</div>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">{{ number_format((float) $item->quantity, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $item->unit }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-amber-800">₦{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-emerald-800">
                                        ₦{{ number_format((float) $item->line_total, 2) }}
                                    </td>

                                    @can('update', $quotation)
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <div class="flex items-center justify-end gap-2">
                                                <button type="button" data-open-dialog="quotation-item-edit-{{ $item->id }}" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>Edit
                                                </button>

                                                <form
                                                    method="POST"
                                                    action="{{ route('quotation-items.destroy', [$quotation, $item]) }}"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-3 text-xs font-semibold text-rose-800 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Remove
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Edit item dialogs (one per item, opened from the mobile card or the table row) --}}
                @can('update', $quotation)
                    @foreach($quotation->items as $item)
                        <dialog id="quotation-item-edit-{{ $item->id }}" class="m-auto max-h-[90vh] w-[calc(100vw-1.5rem)] max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
                            <form
                                method="POST"
                                action="{{ route('quotation-items.update', [$quotation, $item]) }}"
                                class="oy-form p-4 sm:p-6"
                            >
                                @csrf
                                @method('PATCH')

                                <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg></span>
                                    <span class="min-w-0 break-words">Edit {{ $item->item_name }}</span>
                                </h3>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2 sm:gap-4">

                                    <label class="block sm:col-span-2">
                                        <span class="block text-sm font-semibold text-slate-800">Item Name <span class="text-rose-600" aria-hidden="true">*</span></span>
                                        <input
                                            type="text"
                                            name="item_name"
                                            value="{{ $item->item_name }}"
                                            class="mt-1.5 {{ $fieldBase }} border-slate-300 px-3"
                                            required
                                        >
                                    </label>

                                    <label class="block">
                                        <span class="block text-sm font-semibold text-sky-800">Quantity <span class="text-rose-600" aria-hidden="true">*</span></span>
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="{{ $item->quantity }}"
                                            min="0.01"
                                            step="0.01"
                                            class="mt-1.5 {{ $fieldBase }} border-slate-300 px-3"
                                            required
                                        >
                                    </label>

                                    <label class="block">
                                        <span class="block text-sm font-semibold text-violet-800">Unit <span class="text-rose-600" aria-hidden="true">*</span></span>
                                        <input
                                            type="text"
                                            name="unit"
                                            value="{{ $item->unit }}"
                                            class="mt-1.5 {{ $fieldBase }} border-slate-300 px-3"
                                            required
                                        >
                                    </label>

                                    <div class="sm:col-span-2">
                                        <label class="block">
                                            <span class="block text-sm font-semibold text-amber-800">Agreed Unit Price <span class="text-rose-600" aria-hidden="true">*</span></span>
                                            <span class="relative mt-1.5 block">
                                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                                <input
                                                    type="number"
                                                    name="unit_price"
                                                    value="{{ $item->unit_price }}"
                                                    min="0"
                                                    step="0.01"
                                                    class="{{ $fieldBase }} border-slate-300 pl-8 pr-3"
                                                    required
                                                >
                                            </span>
                                        </label>
                                    </div>

                                    <label class="block sm:col-span-2">
                                        <span class="block text-sm font-semibold text-slate-800">Description</span>
                                        <textarea
                                            name="description"
                                            rows="3"
                                            class="mt-1.5 {{ $fieldBase }} border-slate-300 px-3"
                                        >{{ $item->description }}</textarea>
                                    </label>

                                </div>

                                <div class="mt-4 flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                                    <button type="button" data-close-dialog class="inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto">Cancel</button>
                                    <button
                                        type="submit"
                                        class="oy-btn oy-btn-primary w-full justify-center sm:w-auto"
                                    >
                                        Save Item
                                    </button>
                                </div>
                            </form>
                        </dialog>
                    @endforeach
                @endcan

            @endif

        </div>

        @can('update', $quotation)
            <div class="border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:px-6 sm:py-5">

                <form
                    method="POST"
                    action="{{ route('quotation-items.store', $quotation) }}" data-submit-spinner
                    class="oy-form"
                >
                    @csrf

                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 sm:text-base">
                                Add Item
                            </h3>

                            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                                Enter the exact commercial values being offered. The line total is calculated on the server.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">

                        <div>
                            <label for="quotation-product-specification" class="block text-sm font-semibold text-slate-800">Product Specification</label>

                            <select
                                id="quotation-product-specification"
                                name="product_specification_id"
                                class="mt-1.5 {{ $fieldBase }} {{ $errors->has('product_specification_id') ? 'border-red-300' : 'border-slate-300' }} px-3"
                            >
                                <option value="">Custom item</option>
                            </select>

                            <p class="mt-1.5 text-xs text-slate-500">
                                Select an organization's active Product Specification or use a custom item.
                            </p>

                            @error('product_specification_id')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="quotation-item-name" class="block text-sm font-semibold text-slate-800">
                                Item Name <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>

                            <input
                                id="quotation-item-name"
                                type="text"
                                name="item_name"
                                value="{{ old('item_name') }}"
                                class="mt-1.5 {{ $fieldBase }} {{ $errors->has('item_name') ? 'border-red-300' : 'border-slate-300' }} px-3"
                                required
                                placeholder="e.g. White School Shirt"
                            >

                            @error('item_name')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="quotation-item-unit" class="block text-sm font-semibold text-violet-800">
                                Unit <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>

                            <input
                                id="quotation-item-unit"
                                type="text"
                                name="unit"
                                value="{{ old('unit', 'piece') }}"
                                class="mt-1.5 {{ $fieldBase }} {{ $errors->has('unit') ? 'border-red-300' : 'border-slate-300' }} px-3"
                                required
                            >

                            @error('unit')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="quotation-item-quantity" class="block text-sm font-semibold text-sky-800">
                                Quantity <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>

                            <input
                                id="quotation-item-quantity"
                                type="number"
                                name="quantity"
                                value="{{ old('quantity', 1) }}"
                                min="0.01"
                                step="0.01"
                                class="mt-1.5 {{ $fieldBase }} {{ $errors->has('quantity') ? 'border-red-300' : 'border-slate-300' }} px-3"
                                required
                            >

                            @error('quantity')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="quotation-item-unit-price" class="block text-sm font-semibold text-amber-800">
                                Agreed Unit Price <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>

                            <div class="relative mt-1.5">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500">₦</span>
                                <input
                                    id="quotation-item-unit-price"
                                    type="number"
                                    name="unit_price"
                                    value="{{ old('unit_price') }}"
                                    min="0"
                                    step="0.01"
                                    class="{{ $fieldBase }} {{ $errors->has('unit_price') ? 'border-red-300' : 'border-slate-300' }} pl-8 pr-3"
                                    required
                                    placeholder="0.00"
                                >
                            </div>

                            @error('unit_price')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <label for="quotation-item-description" class="block text-sm font-semibold text-slate-800">Description</label>

                            <textarea
                                id="quotation-item-description"
                                name="description"
                                rows="3"
                                class="mt-1.5 {{ $fieldBase }} {{ $errors->has('description') ? 'border-red-300' : 'border-slate-300' }} px-3"
                                placeholder="Commercial description or quoted specification..."
                            >{{ old('description') }}</textarea>

                            @error('description')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    <div class="mt-4 flex justify-end border-t border-slate-100 pt-4">
                        <button data-loading-text="Adding item..." type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            Add Quotation Item
                        </button>
                    </div>

                </form>

            </div>
        @endcan

    </section>

    @if($quotation->terms)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-200 bg-gradient-to-r from-violet-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Terms</h2>
            </div>

            <p class="whitespace-pre-line break-words px-4 py-4 text-sm leading-6 text-slate-700 sm:px-6 sm:py-5">{{ $quotation->terms }}</p>
        </section>
    @endif

    @if($quotation->notes)
        <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-amber-200 bg-gradient-to-r from-amber-50 via-white to-slate-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h4"/></svg>
                </span>
                <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Internal Notes</h2>
            </div>

            <p class="whitespace-pre-line break-words px-4 py-4 text-sm leading-6 text-slate-700 sm:px-6 sm:py-5">{{ $quotation->notes }}</p>
        </section>
    @endif

</div>
    @include('quotations.partials.lifecycle-actions', ['quotation' => $quotation])

@endsection