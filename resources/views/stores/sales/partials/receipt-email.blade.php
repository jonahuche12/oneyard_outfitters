@php
    $dialogId = 'receipt-email-'.$sale->id;
    $reopen = session('receipt_dialog') === $dialogId;
    $prefill = $reopen ? old('email') : $sale->customer_email;
@endphp
<dialog id="{{ $dialogId }}" class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ route('stores.sales.sale.receipt.email', ['store' => $store, 'sale' => $sale]) }}" class="p-5" onsubmit="var b=this.querySelector('[type=submit]');b.disabled=true;b.textContent='Sending...'">
        @csrf
        <h3 class="text-base font-bold">Email receipt {{ $sale->sale_number }}</h3>
        <p class="mt-1 text-sm text-slate-500">The receipt PDF is emailed to the customer. A copy also goes to the store coordinator when someone else sends it.</p>

        @if ($reopen && $errors->any())
            <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif

        <div class="mt-4">
            <label for="{{ $dialogId }}-email" class="block text-sm font-semibold text-slate-700">Customer email</label>
            <input id="{{ $dialogId }}-email" name="email" type="email" required maxlength="190" autocomplete="off" value="{{ $prefill }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
        </div>

        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" onclick="this.closest('dialog').close()" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
            <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Send receipt</button>
        </div>
    </form>
</dialog>
@if ($reopen)
    <script>document.getElementById(@json($dialogId)).showModal();</script>
@endif
