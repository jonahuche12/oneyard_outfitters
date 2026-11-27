@if ($config)
    <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-3">
        @isset($title)<h3 class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $title }}</h3>@endisset
        <div class="relative w-full {{ $height ?? 'h-64' }}">
            <canvas data-store-chart="generic" data-chart-config="{{ json_encode($config) }}" role="img" aria-label="{{ $title ?? 'Chart' }}"></canvas>
        </div>
        @isset($note)<p class="mt-2 text-xs text-slate-500">{{ $note }}</p>@endisset
    </div>
@endif
