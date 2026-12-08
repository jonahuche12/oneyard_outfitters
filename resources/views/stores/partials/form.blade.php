@php($isEdit = isset($store))

<div class="space-y-6">

    {{-- Identity --}}
    <div>
        <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
            </span>
            Identity
        </h3>

        <div class="mt-3 grid gap-4 sm:grid-cols-2 sm:gap-5">
            <div>
                <label for="store-name" class="block text-sm font-semibold text-slate-800">Store name</label>
                <input
                    id="store-name"
                    name="name"
                    type="text"
                    maxlength="120"
                    required
                    value="{{ old('name', $store->name ?? '') }}"
                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                    class="mt-1.5 block w-full rounded-lg border {{ $errors->has('name') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="store-code" class="block text-sm font-semibold text-slate-800">Code</label>
                <input
                    id="store-code"
                    name="code"
                    type="text"
                    maxlength="20"
                    required
                    value="{{ old('code', $store->code ?? '') }}"
                    aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                    class="mt-1.5 block w-full rounded-lg border {{ $errors->has('code') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm uppercase text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                <p class="mt-1.5 text-xs text-slate-500">Letters, numbers and hyphens, for example IKJ-01. Saved in capitals.</p>
                @error('code')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="store-type" class="block text-sm font-semibold text-slate-800">Type</label>

                @if ($isEdit)
                    <p id="store-type" class="mt-1.5 flex flex-wrap items-center gap-x-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-900">
                        {{ $store->isWarehouse() ? 'General warehouse' : 'Store' }}
                        <span class="text-xs font-normal text-slate-500">(cannot be changed)</span>
                    </p>
                @else
                    <select
                        id="store-type"
                        name="type"
                        required
                        aria-invalid="{{ $errors->has('type') ? 'true' : 'false' }}"
                        class="mt-1.5 block w-full rounded-lg border {{ $errors->has('type') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="store" @selected(old('type', 'store') === 'store')>Store</option>
                        <option value="warehouse" @selected(old('type') === 'warehouse') @disabled($warehouseExists)>General warehouse</option>
                    </select>

                    @if ($warehouseExists)
                        <p class="mt-1.5 text-xs text-slate-500">A general warehouse already exists.</p>
                    @endif

                    @error('type')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                @endif
            </div>
        </div>
    </div>

    {{-- Contact --}}
    <div class="border-t border-slate-100 pt-6">
        <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            </span>
            Contact
        </h3>

        <div class="mt-3 grid gap-4 sm:grid-cols-2 sm:gap-5">
            <div>
                <label for="store-phone" class="block text-sm font-semibold text-slate-800">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                <input
                    id="store-phone"
                    name="phone"
                    type="text"
                    maxlength="30"
                    value="{{ old('phone', $store->phone ?? '') }}"
                    aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                    class="mt-1.5 block w-full rounded-lg border {{ $errors->has('phone') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500"
                >
                @error('phone')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="store-address" class="block text-sm font-semibold text-slate-800">Address <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea
                    id="store-address"
                    name="address"
                    rows="3"
                    maxlength="500"
                    aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                    class="mt-1.5 block w-full rounded-lg border {{ $errors->has('address') ? 'border-red-300' : 'border-slate-300' }} bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                >{{ old('address', $store->address ?? '') }}</textarea>
                @error('address')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>