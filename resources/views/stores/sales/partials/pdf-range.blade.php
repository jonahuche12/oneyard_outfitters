<dialog id="{{ $dialogId }}" class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
    <form method="GET" action="{{ $action }}" class="p-5" onsubmit="var d=this.closest('dialog');setTimeout(function(){d.close()},400)">
        <h3 class="text-base font-bold">{{ $title }}</h3>
        <p class="mt-1 text-sm text-slate-500">Choose the sale dates to include.</p>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <div>
                <label for="{{ $dialogId }}-from" class="block text-sm font-semibold text-slate-700">From</label>
                <input id="{{ $dialogId }}-from" name="sales_from" type="date" required value="{{ request('sales_from') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </div>
            <div>
                <label for="{{ $dialogId }}-to" class="block text-sm font-semibold text-slate-700">To</label>
                <input id="{{ $dialogId }}-to" name="sales_to" type="date" required value="{{ request('sales_to') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </div>
        </div>
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
            @isset($allUrl)
                <a href="{{ $allUrl }}" class="text-sm font-semibold text-indigo-700 hover:underline">All dates</a>
            @else
                <span></span>
            @endisset
            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <button type="button" onclick="this.closest('dialog').close()" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
                <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Download PDF</button>
            </div>
        </div>
    </form>
</dialog>
