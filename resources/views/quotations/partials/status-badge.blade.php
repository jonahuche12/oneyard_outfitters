@php
    [$quotationBadgeClass, $quotationDotClass] = match ($quotationStatus) {
        \App\Models\Quotation::STATUS_ACCEPTED => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
        \App\Models\Quotation::STATUS_REJECTED,
        \App\Models\Quotation::STATUS_CANCELLED => ['bg-rose-50 text-rose-700 ring-rose-200', 'bg-rose-500'],
        \App\Models\Quotation::STATUS_SENT => ['bg-sky-50 text-sky-700 ring-sky-200', 'bg-sky-500'],
        \App\Models\Quotation::STATUS_DRAFT,
        \App\Models\Quotation::STATUS_EXPIRED => ['bg-amber-50 text-amber-700 ring-amber-200', 'bg-amber-500'],
        default => ['bg-slate-100 text-slate-700 ring-slate-200', 'bg-slate-400'],
    };
@endphp

<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $quotationBadgeClass }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $quotationDotClass }}" aria-hidden="true"></span>
    {{ ucfirst($quotationStatus) }}
</span>