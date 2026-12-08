{{-- Needs: $field, $label, $kind (id|selfie), $accept, plus $cls and $err from the form. --}}
<div data-kyc-upload class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <label class="block text-sm font-semibold text-slate-800" for="{{ $field }}">{{ $label }}</label>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        <div class="overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
            <div data-kyc-sample>
                <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">Sample of what to upload</p>
                @if ($kind === 'id')
                    <svg viewBox="0 0 240 150" class="h-auto w-full" role="img" aria-label="Sample government ID, flat and fully visible">
                        <rect x="4" y="4" width="232" height="142" rx="10" fill="#fff" stroke="#94a3b8" stroke-width="2"/>
                        <rect x="4" y="4" width="232" height="26" rx="10" fill="#e2e8f0"/>
                        <circle cx="56" cy="76" r="18" fill="#cbd5e1"/><path d="M26 124c4-20 18-28 30-28s26 8 30 28z" fill="#cbd5e1"/>
                        <rect x="104" y="58" width="108" height="8" rx="3" fill="#cbd5e1"/><rect x="104" y="76" width="84" height="8" rx="3" fill="#cbd5e1"/>
                        <rect x="104" y="94" width="96" height="8" rx="3" fill="#cbd5e1"/><rect x="104" y="112" width="60" height="8" rx="3" fill="#cbd5e1"/>
                    </svg>
                @else
                    <svg viewBox="0 0 240 170" class="h-auto w-full" role="img" aria-label="Sample selfie holding an ID beside the face">
                        <rect width="240" height="170" rx="10" fill="#f1f5f9"/>
                        <circle cx="96" cy="62" r="30" fill="#cbd5e1"/><path d="M36 160c4-38 30-52 60-52s56 14 60 52z" fill="#cbd5e1"/>
                        <rect x="150" y="92" width="76" height="50" rx="5" fill="#fff" stroke="#64748b" stroke-width="2"/>
                        <circle cx="168" cy="114" r="8" fill="#cbd5e1"/><rect x="182" y="106" width="36" height="5" rx="2" fill="#cbd5e1"/><rect x="182" y="118" width="28" height="5" rx="2" fill="#cbd5e1"/>
                    </svg>
                @endif
            </div>
            <img data-kyc-img class="hidden h-auto max-h-64 w-full rounded-lg object-contain" alt="Preview of the file you chose">
            <div data-kyc-doc class="hidden rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-700"><span class="font-semibold">PDF selected:</span> <span data-kyc-name class="break-all"></span></div>
        </div>
        <ul class="space-y-2 rounded-xl bg-indigo-50/60 p-3 text-xs text-slate-700">
            @php
                $tips = $kind === 'id'
                    ? ['All four corners of the ID are visible.', 'Text is sharp and readable, no glare or shadow.', 'Photo of the original, not a screenshot of a screenshot.', 'Valid, not expired.']
                    : ['Your face is centred and clearly visible.', 'Hold the same ID next to your face, text readable.', 'Plain background, good light.', 'No hat, sunglasses or filters.'];
            @endphp
            @foreach ($tips as $tip)
                <li class="flex items-start gap-2">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m5 12 4 4L19 6"/></svg>
                    <span>{{ $tip }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    <input id="{{ $field }}" type="file" name="{{ $field }}" accept="{{ $accept }}" data-kyc-input class="{{ $cls($field) }} mt-3 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" required>
    <p data-kyc-error class="mt-1.5 hidden text-xs font-medium text-rose-700" role="alert"></p>
    <button type="button" data-kyc-clear class="mt-1.5 hidden rounded text-xs font-semibold text-indigo-700 underline focus:outline-none focus:ring-2 focus:ring-indigo-500">Choose a different file</button>
    {{ $err($field) }}
</div>