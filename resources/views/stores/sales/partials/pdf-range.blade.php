@php
    $hidden = $hidden ?? [];
    $showRange = $showRange ?? true;
    $optional = isset($allUrl);
    $reopen = session('pdf_dialog') === $dialogId;
@endphp
<dialog id="{{ $dialogId }}" class="m-auto w-[calc(100vw-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ $action }}" class="p-5" onsubmit="var f=this,d=f.closest('dialog');setTimeout(function(){d.close();f.reset()},400)">
        @csrf
        <input type="hidden" name="pdf_dialog" value="{{ $dialogId }}">
        @foreach ($hidden as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <h3 class="text-base font-bold">{{ $title }}</h3>
        <p class="mt-1 text-sm text-slate-500">The PDF is locked with a password. Only people who know it can open the file. The password cannot be recovered, so share it separately and keep a copy.</p>

        @if ($reopen && $errors->any())
            <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif

        @if ($showRange)
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div>
                    <label for="{{ $dialogId }}-from" class="block text-sm font-semibold text-slate-700">From</label>
                    <input id="{{ $dialogId }}-from" name="sales_from" type="date" @unless($optional) required @endunless value="{{ request('sales_from') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="{{ $dialogId }}-to" class="block text-sm font-semibold text-slate-700">To</label>
                    <input id="{{ $dialogId }}-to" name="sales_to" type="date" @unless($optional) required @endunless value="{{ request('sales_to') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            @if ($optional)<p class="mt-1 text-xs text-slate-500">Leave both empty for all dates.</p>@endif
        @endif

        <div class="mt-4 grid gap-3">
            <div>
                <label for="{{ $dialogId }}-pw" class="block text-sm font-semibold text-slate-700">PDF password</label>
                <input id="{{ $dialogId }}-pw" name="pdf_password" type="password" required minlength="6" maxlength="64" autocomplete="new-password" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </div>
            <div>
                <label for="{{ $dialogId }}-pw2" class="block text-sm font-semibold text-slate-700">Confirm password</label>
                <input id="{{ $dialogId }}-pw2" name="pdf_password_confirmation" type="password" required minlength="6" maxlength="64" autocomplete="new-password" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </div>
        </div>

        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" onclick="this.closest('dialog').close()" class="oy-btn oy-btn-secondary w-full justify-center sm:w-auto">Cancel</button>
            <button type="submit" class="oy-btn oy-btn-primary w-full justify-center sm:w-auto">Lock and download</button>
        </div>
    </form>
</dialog>
@if ($reopen)
    <script>document.getElementById(@json($dialogId)).showModal();</script>
@endif
