@extends('layouts.app')

@section('content')
@php
    // Shared form-control styling.
    $field = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1';
    $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $cls = fn (string $key) => $field.' '.($errors->has($key) ? $fieldBad : $fieldOk);
    $lbl = 'block text-sm font-semibold text-slate-800';
    $headBase = 'flex items-start gap-3 border-b border-slate-100 px-4 py-4 sm:px-6';
    $chipBase = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1';
@endphp

<div class="mx-auto max-w-5xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Page identity --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <a href="{{ route('organizations.show', $organization) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 transition hover:text-white sm:text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Back to {{ $organization->name }}
            </a>

            <div class="mt-3 sm:mt-4">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                    Editing
                </span>
                <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">Edit Organization</h1>
                <p class="mt-1 text-xs text-slate-300 sm:text-sm">
                    Update the organization's information. Its organization code remains
                    stable once assigned.
                </p>
            </div>
        </div>
    </section>

    {{-- Identity Reference --}}
    <section class="flex flex-col gap-3 rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-3 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
        <div class="flex min-w-0 items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 9h14M5 15h14M10 4 8 20M16 4l-2 16"/></svg></span>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Organization Code</div>
                <div class="mt-1 break-words font-mono text-sm font-semibold text-slate-900">{{ $organization->organization_code }}</div>
            </div>
        </div>

        <div>
            @if ($organization->is_active)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    Active
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    Inactive
                </span>
            @endif
        </div>
    </section>

    {{-- Form --}}
    <form
        method="POST"
        action="{{ route('organizations.update', $organization) }}"
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
    >
        @csrf
        @method('PUT')

        {{-- Identity --}}
        <section>
            <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-indigo-50">
                <span class="{{ $chipBase }} bg-indigo-100 text-indigo-700 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/><path d="M9 9h.01M15 9h.01"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Organization Identity</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Update the organization's classification and name.</p>
                </div>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">

                <div class="sm:col-span-2">
                    <label for="name" class="{{ $lbl }}">
                        Organization name <span class="text-red-500">*</span>
                    </label>

                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $organization->name) }}"
                        autocomplete="organization"
                        required
                        autofocus
                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('name') }}"
                    >

                    @error('name')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="type" class="{{ $lbl }}">
                        Organization type <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="type"
                        name="type"
                        required
                        aria-invalid="{{ $errors->has('type') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('type') }}"
                    >
                        @foreach ([
                            'school' => 'School',
                            'company' => 'Company',
                            'church' => 'Church',
                            'ngo' => 'NGO',
                            'government' => 'Government',
                            'association' => 'Association',
                            'other' => 'Other',
                        ] as $value => $label)
                            <option
                                value="{{ $value }}"
                                @selected(old('type', $organization->type) === $value)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    @error('type')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ownership" class="{{ $lbl }}">
                        Ownership <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="ownership"
                        name="ownership"
                        required
                        aria-invalid="{{ $errors->has('ownership') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('ownership') }}"
                    >
                        @foreach ([
                            'private' => 'Private',
                            'public' => 'Public',
                            'government' => 'Government',
                            'non_profit' => 'Non-profit',
                            'other' => 'Other',
                        ] as $value => $label)
                            <option
                                value="{{ $value }}"
                                @selected(old('ownership', $organization->ownership) === $value)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    @error('ownership')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Contact Information --}}
        <section class="border-t border-slate-200">
            <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-sky-50">
                <span class="{{ $chipBase }} bg-sky-100 text-sky-700 ring-sky-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Contact Information</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Update the organization's contact channels.</p>
                </div>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">

                <div>
                    <label for="phone" class="{{ $lbl }}">Phone</label>

                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone', $organization->phone) }}"
                        autocomplete="tel"
                        aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('phone') }}"
                    >

                    @error('phone')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="{{ $lbl }}">Email address</label>

                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $organization->email) }}"
                        autocomplete="email"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('email') }}"
                    >

                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="website" class="{{ $lbl }}">Website</label>

                    <input
                        id="website"
                        type="url"
                        name="website"
                        value="{{ old('website', $organization->website) }}"
                        placeholder="https://example.com"
                        aria-invalid="{{ $errors->has('website') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('website') }}"
                    >

                    @error('website')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Location --}}
        <section class="border-t border-slate-200">
            <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-amber-50">
                <span class="{{ $chipBase }} bg-amber-100 text-amber-700 ring-amber-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Location</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Update the organization's operating location.</p>
                </div>
            </div>

            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6">

                <div class="sm:col-span-2">
                    <label for="address" class="{{ $lbl }}">Address</label>

                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('address') }}"
                    >{{ old('address', $organization->address) }}</textarea>

                    @error('address')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="area" class="{{ $lbl }}">Area / Neighbourhood</label>

                    <input
                        id="area"
                        type="text"
                        name="area"
                        value="{{ old('area', $organization->area) }}"
                        aria-invalid="{{ $errors->has('area') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('area') }}"
                    >

                    @error('area')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="city" class="{{ $lbl }}">City</label>

                    <input
                        id="city"
                        type="text"
                        name="city"
                        value="{{ old('city', $organization->city) }}"
                        aria-invalid="{{ $errors->has('city') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('city') }}"
                    >

                    @error('city')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="lga" class="{{ $lbl }}">LGA</label>

                    <input
                        id="lga"
                        type="text"
                        name="lga"
                        value="{{ old('lga', $organization->lga) }}"
                        aria-invalid="{{ $errors->has('lga') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('lga') }}"
                    >

                    @error('lga')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="state" class="{{ $lbl }}">State</label>

                    <input
                        id="state"
                        type="text"
                        name="state"
                        value="{{ old('state', $organization->state) }}"
                        aria-invalid="{{ $errors->has('state') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('state') }}"
                    >

                    @error('state')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="country" class="{{ $lbl }}">Country</label>

                    <input
                        id="country"
                        type="text"
                        name="country"
                        value="{{ old('country', $organization->country ?: 'Nigeria') }}"
                        aria-invalid="{{ $errors->has('country') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('country') }}"
                    >

                    @error('country')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Notes --}}
        <section class="border-t border-slate-200">
            <div class="{{ $headBase }} bg-gradient-to-r from-slate-50 via-white to-violet-50">
                <span class="{{ $chipBase }} bg-violet-100 text-violet-700 ring-violet-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Notes</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Update useful context about this organization.</p>
                </div>
            </div>

            <div class="p-4 sm:p-6">
                <label for="notes" class="{{ $lbl }} sr-only">Notes</label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="5"
                    placeholder="Additional notes..."
                    aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
                    class="{{ $cls('notes') }}"
                >{{ old('notes', $organization->notes) }}</textarea>

                @error('notes')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </section>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <a href="{{ route('organizations.show', $organization) }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 sm:w-auto">
                Cancel
            </a>

            <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">
                Save Changes
            </button>
        </div>
    </form>

</div>
@endsection