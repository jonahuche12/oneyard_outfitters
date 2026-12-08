<div class="oy-form">
    <div class="oy-form-grid oy-form-grid-2">

        <div class="oy-form-group">
            <label for="name" class="oy-form-label">
                Name <span class="oy-form-required">*</span>
            </label>
            <input id="name" name="name" type="text" required
                   value="{{ old('name', $lead->name ?? '') }}"
                   class="oy-input @error('name') is-invalid @enderror"
                   placeholder="Enter lead name">
            @error('name')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group">
            <label for="email" class="oy-form-label">Email</label>
            <input id="email" type="email" name="email"
                   value="{{ old('email', $lead->email ?? '') }}"
                   class="oy-input @error('email') is-invalid @enderror"
                   placeholder="name@example.com">
            @error('email')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group">
            <label for="phone" class="oy-form-label">
                Phone <span class="oy-form-required">*</span>
            </label>
            <input id="phone" name="phone" type="tel" required
                   value="{{ old('phone', $lead->phone ?? '') }}"
                   class="oy-input @error('phone') is-invalid @enderror"
                   placeholder="Enter phone number">
            @error('phone')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group">
            <label for="organization_name" class="oy-form-label">Organization</label>
            <input id="organization_name" name="organization_name" type="text"
                   value="{{ old('organization_name', $lead->organization_name ?? '') }}"
                   class="oy-input @error('organization_name') is-invalid @enderror"
                   placeholder="Organization name">
            @error('organization_name')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group">
            <label for="category" class="oy-form-label">
                Category <span class="oy-form-required">*</span>
            </label>
            <input id="category" name="category" type="text" required
                   value="{{ old('category', $lead->category ?? '') }}"
                   class="oy-input @error('category') is-invalid @enderror"
                   placeholder="Lead category">
            @error('category')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group">
            <label for="source" class="oy-form-label">
                Source <span class="oy-form-required">*</span>
            </label>
            <select id="source" name="source" required
                    class="oy-select @error('source') is-invalid @enderror">
                @foreach([
                    'website' => 'Website',
                    'facebook' => 'Facebook',
                    'instagram' => 'Instagram',
                    'whatsapp' => 'WhatsApp',
                    'referral' => 'Referral',
                    'physical_visit' => 'Physical Visit',
                    'existing_client' => 'Existing Client',
                    'other' => 'Other',
                ] as $value => $label)
                    <option value="{{ $value }}"
                        @selected(old('source', $lead->source ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('source')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group">
            <label for="status" class="oy-form-label">Status</label>
            <select id="status" name="status"
                    class="oy-select @error('status') is-invalid @enderror">
                @foreach(['new', 'contacted', 'qualified', 'converted', 'lost'] as $status)
                    <option value="{{ $status }}"
                        @selected(old('status', $lead->status ?? 'new') === $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group sm:col-span-2">
            <label for="message" class="oy-form-label">Message</label>
            <textarea id="message" name="message" rows="5"
                      class="oy-textarea @error('message') is-invalid @enderror"
                      placeholder="Lead message or initial enquiry">{{ old('message', $lead->message ?? '') }}</textarea>
            @error('message')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="oy-form-group sm:col-span-2">
            <label for="notes" class="oy-form-label">Internal Notes</label>
            <textarea id="notes" name="notes" rows="4"
                      class="oy-textarea @error('notes') is-invalid @enderror"
                      placeholder="Internal notes for the Oneyard team">{{ old('notes', $lead->notes ?? '') }}</textarea>
            @error('notes')
                <p class="oy-error">{{ $message }}</p>
            @enderror
        </div>

    </div>

    @if($errors->any())
        <div class="oy-alert oy-alert-danger mt-5" role="alert">
            <p class="font-medium">Please correct the highlighted fields.</p>
        </div>
    @endif
</div>
@php
    // Shared form-control styling (this partial is used by both create and edit).
    $field = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1';
    $fieldOk = 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500';
    $fieldBad = 'border-red-300 focus:border-red-500 focus:ring-red-500';
    $cls = fn (string $key) => $field.' '.($errors->has($key) ? $fieldBad : $fieldOk);
    $label = 'block text-sm font-semibold text-slate-800';
@endphp

<div class="space-y-6 sm:space-y-8">

    {{-- Contact details --}}
    <section>
        <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-100 text-sky-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg></span>
            Contact details
        </h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">

            <div>
                <label for="name" class="{{ $label }}">
                    Name <span class="text-red-500">*</span>
                </label>
                <input id="name" name="name" type="text" required
                       value="{{ old('name', $lead->name ?? '') }}"
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                       class="mt-1.5 {{ $cls('name') }}"
                       placeholder="Enter lead name">
                @error('name')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="{{ $label }}">Email</label>
                <input id="email" type="email" name="email"
                       value="{{ old('email', $lead->email ?? '') }}"
                       aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                       class="mt-1.5 {{ $cls('email') }}"
                       placeholder="name@example.com">
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="{{ $label }}">
                    Phone <span class="text-red-500">*</span>
                </label>
                <input id="phone" name="phone" type="tel" required
                       value="{{ old('phone', $lead->phone ?? '') }}"
                       aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                       class="mt-1.5 {{ $cls('phone') }}"
                       placeholder="Enter phone number">
                @error('phone')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="organization_name" class="{{ $label }}">Organization</label>
                <input id="organization_name" name="organization_name" type="text"
                       value="{{ old('organization_name', $lead->organization_name ?? '') }}"
                       aria-invalid="{{ $errors->has('organization_name') ? 'true' : 'false' }}"
                       class="mt-1.5 {{ $cls('organization_name') }}"
                       placeholder="Organization name">
                @error('organization_name')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    {{-- Classification --}}
    <section class="border-t border-slate-100 pt-6 sm:pt-8">
        <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12V4h8l10 10-8 8L3 12Z"/><path d="M7.5 8h.01"/></svg></span>
            Classification
        </h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">

            <div>
                <label for="category" class="{{ $label }}">
                    Category <span class="text-red-500">*</span>
                </label>
                <input id="category" name="category" type="text" required
                       value="{{ old('category', $lead->category ?? '') }}"
                       aria-invalid="{{ $errors->has('category') ? 'true' : 'false' }}"
                       class="mt-1.5 {{ $cls('category') }}"
                       placeholder="Lead category">
                @error('category')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="source" class="{{ $label }}">
                    Source <span class="text-red-500">*</span>
                </label>
                <select id="source" name="source" required
                        aria-invalid="{{ $errors->has('source') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('source') }}">
                    @foreach([
                        'website' => 'Website',
                        'facebook' => 'Facebook',
                        'instagram' => 'Instagram',
                        'whatsapp' => 'WhatsApp',
                        'referral' => 'Referral',
                        'physical_visit' => 'Physical Visit',
                        'existing_client' => 'Existing Client',
                        'other' => 'Other',
                    ] as $value => $optionLabel)
                        <option value="{{ $value }}"
                            @selected(old('source', $lead->source ?? '') === $value)>
                            {{ $optionLabel }}
                        </option>
                    @endforeach
                </select>
                @error('source')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="{{ $label }}">Status</label>
                <select id="status" name="status"
                        aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"
                        class="mt-1.5 {{ $cls('status') }}">
                    @foreach(['new', 'contacted', 'qualified', 'converted', 'lost'] as $status)
                        <option value="{{ $status }}"
                            @selected(old('status', $lead->status ?? 'new') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
                @error('status')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    {{-- Enquiry and notes --}}
    <section class="border-t border-slate-100 pt-6 sm:pt-8">
        <h3 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.5 7.2L4 20l1-4.5A8 8 0 1 1 21 12Z"/></svg></span>
            Enquiry and notes
        </h3>

        <div class="mt-4 grid gap-4">

            <div>
                <label for="message" class="{{ $label }}">Message</label>
                <textarea id="message" name="message" rows="5"
                          aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}"
                          class="mt-1.5 {{ $cls('message') }}"
                          placeholder="Lead message or initial enquiry">{{ old('message', $lead->message ?? '') }}</textarea>
                @error('message')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="notes" class="{{ $label }}">Internal Notes</label>
                <textarea id="notes" name="notes" rows="4"
                          aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
                          class="mt-1.5 {{ $cls('notes') }}"
                          placeholder="Internal notes for the Oneyard team">{{ old('notes', $lead->notes ?? '') }}</textarea>
                @error('notes')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </section>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-medium">Please correct the highlighted fields.</p>
        </div>
    @endif
</div>