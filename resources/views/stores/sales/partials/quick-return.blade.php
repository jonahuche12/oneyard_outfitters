@php
    $panel = \App\Support\Stores\StoreReturnsPanel::forStore($store);
    $quickFailed = $errors->any() && old('_quick');
    $inp = 'block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100';
@endphp

<section class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm sm:p-5" aria-label="Returns">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold tracking-tight text-slate-950">Returns</h2>
            <p class="text-xs text-slate-500 sm:text-sm">Use quick return when the customer cannot say which sale it came from. Returns on a known sale are recorded inside that sale.</p>
        </div>
        @if ($canRecordSales)
            <button type="button" data-quick-return-open class="oy-btn oy-btn-primary min-h-10">Quick return</button>
        @endif
    </div>

    <details class="mt-3">
        <summary class="cursor-pointer text-sm font-semibold text-slate-700">Recent returns ({{ $panel['returns']->count() }})</summary>
        @if ($panel['returns']->isEmpty())
            <p class="mt-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-center text-sm text-slate-500">No returns recorded yet.</p>
        @else
            <div class="mt-2 overflow-x-auto">
                <table class="min-w-full text-left text-xs sm:text-sm">
                    <thead class="text-[11px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Date</th><th class="py-2 pr-3">Item</th><th class="py-2 pr-3">Qty</th>
                            <th class="py-2 pr-3">Value</th><th class="py-2 pr-3">Refunded</th><th class="py-2 pr-3">Owed</th><th class="py-2">Kind</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($panel['returns'] as $r)
                            <tr>
                                <td class="py-2 pr-3 whitespace-nowrap">{{ $r->created_at?->timezone(config('stores.timezone', 'Africa/Lagos'))->format('d M Y, h:i A') }}</td>
                                <td class="py-2 pr-3">{{ $r->stockItem?->name ?? 'Stock item' }}</td>
                                <td class="py-2 pr-3 tabular-nums">{{ rtrim(rtrim(number_format((float) $r->quantity, 3, '.', ''), '0'), '.') }}</td>
                                <td class="py-2 pr-3 tabular-nums">&#8358;{{ number_format((float) $r->return_value, 2) }}</td>
                                <td class="py-2 pr-3 tabular-nums">&#8358;{{ number_format((float) $r->refunded_amount, 2) }}</td>
                                <td class="py-2 pr-3 tabular-nums">&#8358;{{ number_format((float) $r->owedAmount(), 2) }}</td>
                                <td class="py-2">{{ $r->stock_sale_id ? 'On a sale' : 'Quick' }}@if ($r->condition === 'damaged') &middot; damaged @endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </details>
</section>

@if ($canRecordSales)
<dialog id="quick-return-dialog" @if ($quickFailed) data-reopen-quick-return @endif
        class="m-auto w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60">
    <form method="POST" action="{{ route('stores.sales.returns.store', $store) }}" data-submit-spinner class="flex max-h-[90dvh] flex-col">
        @csrf
        <input type="hidden" name="_quick" value="1">

        <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3 sm:px-6">
            <div>
                <h2 class="text-base font-bold text-slate-950">Quick return</h2>
                <p class="text-xs text-slate-500">Assistants can record quick returns up to &#8358;{{ number_format((float) config('stores.quick_return_assistant_limit', 20000), 0) }}. Larger ones need the coordinator.</p>
            </div>
            <button type="button" data-quick-return-close aria-label="Close" class="rounded-xl px-2 py-1 text-slate-500 hover:bg-slate-100">&times;</button>
        </header>

        <div class="grid min-h-0 flex-1 grid-cols-1 gap-3 overflow-y-auto px-4 py-4 sm:grid-cols-2 sm:px-6">
            @if ($quickFailed)
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 sm:col-span-2 sm:text-sm">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Item</label>
                <select name="stock_item_id" required class="{{ $inp }}">
                    <option value="">Choose an item</option>
                    @foreach ($panel['items'] as $it)
                        <option value="{{ $it->id }}" @selected($quickFailed && (int) old('stock_item_id') === (int) $it->id)>{{ $it->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Quantity returned</label>
                <input name="quantity" type="number" step="0.001" min="0.001" required inputmode="decimal" value="{{ $quickFailed ? old('quantity') : '' }}" class="{{ $inp }}">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Price it was sold at (&#8358; each)</label>
                <input name="unit_price" type="number" step="0.01" min="0.01" required inputmode="decimal" value="{{ $quickFailed ? old('unit_price') : '' }}" class="{{ $inp }}">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Customer name</label>
                <input name="customer_name" required maxlength="150" value="{{ $quickFailed ? old('customer_name') : '' }}" class="{{ $inp }}">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Customer phone</label>
                <input name="customer_phone" required maxlength="30" value="{{ $quickFailed ? old('customer_phone') : '' }}" class="{{ $inp }}">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Condition</label>
                <select name="condition" class="{{ $inp }}">
                    <option value="restock" @selected(! $quickFailed || old('condition') !== 'damaged')>Good, put back in stock</option>
                    <option value="damaged" @selected($quickFailed && old('condition') === 'damaged')>Damaged, quarantine</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Refund now (&#8358;) <span class="font-normal text-slate-400">(optional)</span></label>
                <input name="refund_amount" type="number" step="0.01" min="0" inputmode="decimal" value="{{ $quickFailed ? old('refund_amount') : '' }}" class="{{ $inp }}">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Refund method</label>
                <select name="refund_method" class="{{ $inp }}">
                    <option value="">None</option>
                    <option value="cash" @selected($quickFailed && old('refund_method') === 'cash')>Cash</option>
                    <option value="bank" @selected($quickFailed && old('refund_method') === 'bank')>Bank</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Reason</label>
                <input name="reason" required minlength="5" maxlength="500" value="{{ $quickFailed ? old('reason') : '' }}" class="{{ $inp }}">
            </div>

            <p class="text-xs text-slate-500 sm:col-span-2">Any part of the value not refunded now is recorded as money the store owes this customer.</p>
        </div>

        <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-4 py-3 sm:flex-row sm:justify-end sm:px-6">
            <button type="button" data-quick-return-close class="oy-btn min-h-10">Cancel</button>
            <button type="submit" data-loading-text="Recording&hellip;" class="oy-btn oy-btn-primary min-h-10">Record return</button>
        </footer>
    </form>
</dialog>

<script>
(function () {
    var d = document.getElementById('quick-return-dialog');
    if (!d || typeof d.showModal !== 'function') { return; }
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-quick-return-open]') && !d.open) { d.showModal(); }
        if (e.target.closest('[data-quick-return-close]') && d.open) { d.close(); }
    });
    if (d.hasAttribute('data-reopen-quick-return')) { d.showModal(); }
})();
</script>
@endif
