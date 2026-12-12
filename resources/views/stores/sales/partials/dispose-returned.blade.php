@php
    $panel = \App\Support\Stores\StoreReturnsPanel::forStore($store);
    $disposeFailed = $errors->any() && old('_dispose');
    $inp = 'block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-rose-500 focus:ring-2 focus:ring-rose-100';
@endphp

@if ($panel['isCoordinator'] && $panel['disposable']->isNotEmpty())
<section class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm sm:p-5" aria-label="Damaged returns waiting">
    <h2 class="text-base font-bold tracking-tight text-slate-950">Damaged returns waiting</h2>
    <p class="text-xs text-slate-500 sm:text-sm">Release an item back to available stock at cost, or write it off as a stock loss. No cash is involved.</p>
    <ul class="mt-3 divide-y divide-slate-100">
        @foreach ($panel['disposable'] as $row)
            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                <span class="text-sm font-semibold text-slate-900">{{ $row->name }} <span class="font-normal text-slate-500">({{ rtrim(rtrim($row->disposable, '0'), '.') }} waiting)</span></span>
                <button type="button" data-dispose-open data-item="{{ $row->id }}" data-name="{{ $row->name }}" data-max="{{ $row->disposable }}" class="oy-btn min-h-10">Dispose</button>
            </li>
        @endforeach
    </ul>
</section>

<dialog id="dispose-dialog" @if ($disposeFailed) data-reopen-dispose @endif
        class="m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/60">
    <form method="POST" action="{{ route('stores.sales.returns.dispose', $store) }}" data-submit-spinner class="flex flex-col">
        @csrf
        <input type="hidden" name="_dispose" value="1">
        <input type="hidden" name="stock_item_id" id="dispose-item" value="{{ $disposeFailed ? old('stock_item_id') : '' }}">
        <header class="border-b border-slate-100 px-4 py-3 sm:px-6">
            <h2 class="text-base font-bold text-slate-950">Dispose of returned stock</h2>
            <p class="text-xs text-slate-500" id="dispose-name"></p>
        </header>
        <div class="space-y-3 px-4 py-4 sm:px-6">
            @if ($disposeFailed)
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 sm:text-sm">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">What to do</label>
                <select name="mode" class="{{ $inp }}">
                    <option value="release" @selected(! $disposeFailed || old('mode') !== 'write_off')>Release back to available stock</option>
                    <option value="write_off" @selected($disposeFailed && old('mode') === 'write_off')>Write off as a loss</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Quantity <span class="font-normal text-slate-400" id="dispose-max"></span></label>
                <input name="quantity" id="dispose-qty" type="number" step="0.001" min="0.001" required inputmode="decimal" value="{{ $disposeFailed ? old('quantity') : '' }}" class="{{ $inp }}">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Reason (at least 10 characters)</label>
                <input name="reason" required minlength="10" maxlength="500" value="{{ $disposeFailed ? old('reason') : '' }}" class="{{ $inp }}">
            </div>
        </div>
        <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-4 py-3 sm:flex-row sm:justify-end sm:px-6">
            <button type="button" data-dispose-close class="oy-btn min-h-10">Cancel</button>
            <button type="submit" data-loading-text="Saving&hellip;" class="oy-btn oy-btn-primary min-h-10">Confirm</button>
        </footer>
    </form>
</dialog>

<script>
(function () {
    var d = document.getElementById('dispose-dialog');
    if (!d || typeof d.showModal !== 'function') { return; }
    document.addEventListener('click', function (e) {
        var o = e.target.closest('[data-dispose-open]');
        if (o && !d.open) {
            document.getElementById('dispose-item').value = o.getAttribute('data-item');
            document.getElementById('dispose-name').textContent = o.getAttribute('data-name');
            document.getElementById('dispose-max').textContent = '(up to ' + o.getAttribute('data-max') + ')';
            document.getElementById('dispose-qty').setAttribute('max', o.getAttribute('data-max'));
            d.showModal();
        }
        if (e.target.closest('[data-dispose-close]') && d.open) { d.close(); }
    });
    if (d.hasAttribute('data-reopen-dispose')) { d.showModal(); }
})();
</script>
@endif
