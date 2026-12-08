@php
    $ico = fn (string $paths, string $class = 'h-5 w-5') => new \Illuminate\Support\HtmlString(
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>'
    );
    $bookPaths = '<path d="M4 5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2V5Z"/><path d="M4 19a2 2 0 0 1 2-2h14M9 7h7"/>';
    $dotPaths = '<path d="m5 12 4 4L19 6"/>';
@endphp
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-violet-50 px-4 py-4 sm:px-6">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700 ring-1 ring-violet-200">{{ $ico($bookPaths) }}</span>
        <div class="min-w-0">
            <h3 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">How it works</h3>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">A plain-language summary of the partnership.</p>
        </div>
    </div>

    <div class="p-4 text-xs leading-relaxed text-slate-600 sm:p-6 sm:text-sm">
        <ul class="space-y-3">
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-100 text-violet-700">{{ $ico($dotPaths, 'h-3 w-3') }}</span>
                <span class="min-w-0">Your principal is the money you have invested with Oneyard. It is used in the company's trading activity and is not held in a separate account for you.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-100 text-violet-700">{{ $ico($dotPaths, 'h-3 w-3') }}</span>
                <span class="min-w-0">Profit is shared in cycles. At the end of each cycle, a portion of the company's profit is set aside as a partner pool and divided between partners in proportion to the principal each had at the start of that cycle.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-100 text-violet-700">{{ $ico($dotPaths, 'h-3 w-3') }}</span>
                <span class="min-w-0">A new deposit or reinvestment counts from the first cycle that starts after it is confirmed.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-100 text-violet-700">{{ $ico($dotPaths, 'h-3 w-3') }}</span>
                <span class="min-w-0">If a cycle makes no profit, nothing is shared for that cycle.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-100 text-violet-700">{{ $ico($dotPaths, 'h-3 w-3') }}</span>
                <span class="min-w-0">Your earnings are paid into your wallet. You can withdraw them or reinvest them.</span>
            </li>
        </ul>
        <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">General explanation only. The signed partnership terms apply.</p>
    </div>
</section>