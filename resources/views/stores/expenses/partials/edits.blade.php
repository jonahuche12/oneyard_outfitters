@php
    $edits = $expense->relationLoaded('edits') ? $expense->edits : $expense->edits()->with('editor')->get();
    $label = fn ($value) => ucwords(str_replace('_', ' ', (string) $value));
@endphp

@if ($edits->isNotEmpty())
    <details class="mt-2 rounded-lg border border-amber-200 bg-amber-50/60 px-3 py-2 text-xs text-amber-900">
        <summary class="cursor-pointer font-semibold">Edited {{ $edits->count() }} {{ $edits->count() === 1 ? 'time' : 'times' }}</summary>
        <ul class="mt-2 space-y-2">
            @foreach ($edits as $edit)
                <li class="border-t border-amber-200 pt-2 first:border-t-0 first:pt-0">
                    <p class="font-semibold">{{ $edit->created_at?->format('d M Y, g:i a') }} · {{ $edit->editor?->name ?? 'Unknown' }}</p>
                    <p class="break-words">Reason: {{ $edit->reason }}</p>
                    @if ($edit->old_amount !== $edit->new_amount)
                        <p>Amount: ₦{{ number_format((float) $edit->old_amount, 2) }} → ₦{{ number_format((float) $edit->new_amount, 2) }}</p>
                    @endif
                    @if ($edit->old_category !== $edit->new_category)
                        <p>Category: {{ $label($edit->old_category) }} → {{ $label($edit->new_category) }}</p>
                    @endif
                    @if ($edit->old_payment_method !== $edit->new_payment_method)
                        <p>Payment: {{ strtoupper($edit->old_payment_method) }} → {{ strtoupper($edit->new_payment_method) }}</p>
                    @endif
                    @if ($edit->old_description !== $edit->new_description)
                        <p class="break-words">Description: {{ $edit->old_description }} → {{ $edit->new_description }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </details>
@endif
