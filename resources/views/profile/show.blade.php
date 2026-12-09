@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 p-4 sm:p-6">

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="h-24 bg-gradient-to-r from-slate-900 to-slate-700 sm:h-28"></div>

        <div class="px-5 pb-6 sm:px-8">
            <div class="-mt-12 flex flex-col items-center gap-4 sm:-mt-14 sm:flex-row sm:items-end">
                <div class="relative shrink-0">
                    <div class="rounded-full ring-4 ring-white">
                        <x-ui.avatar :user="$user" :size="104" />
                    </div>

                    <form id="photo-form" method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="contents">
                        @csrf
                        <input id="photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1">
                        <label for="photo-input" id="photo-pick" title="{{ $user->profile_photo_path ? 'Change picture' : 'Add picture' }}"
                               class="absolute bottom-0 right-0 flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-slate-900 text-white shadow transition hover:bg-slate-700 focus-within:ring-2 focus-within:ring-slate-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><circle cx="12" cy="13" r="3.5"/></svg>
                            <span class="sr-only">{{ $user->profile_photo_path ? 'Change profile picture' : 'Add profile picture' }}</span>
                        </label>
                    </form>

                    <div id="photo-busy" class="absolute inset-0 hidden items-center justify-center rounded-full bg-white/70" role="status" aria-live="polite">
                        <svg class="h-6 w-6 animate-spin text-slate-700" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span class="sr-only">Uploading picture</span>
                    </div>
                </div>

                <div class="min-w-0 text-center sm:pb-1 sm:text-left">
                    <h1 class="truncate text-xl font-bold text-slate-900 sm:text-2xl">{{ $user->name }}</h1>
                    <p class="truncate text-sm text-slate-600">{{ $user->email }}</p>
                    @if ($user->phone)<p class="text-sm text-slate-600">{{ $user->phone }}</p>@endif
                </div>

                <span class="rounded-full px-3 py-1 text-xs font-bold sm:ml-auto sm:mb-1 {{ $user->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
            </div>

            <p id="photo-error" class="mt-3 hidden text-center text-sm font-medium text-rose-600 sm:text-left" role="alert"></p>

            @if ($user->profile_photo_path)
                <form method="POST" action="{{ route('profile.photo.destroy') }}" class="mt-3 text-center sm:text-left" data-submit-spinner>
                    @csrf @method('DELETE')
                    <button type="submit" data-loading-text="Removing..." class="text-xs font-medium text-slate-500 hover:text-rose-600 hover:underline">Remove picture</button>
                </form>
            @endif

            <p class="mt-3 text-center text-xs text-slate-500 sm:text-left">JPG, PNG or WebP, up to 2 MB. Only you see your picture; others see your initial.</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Your roles</h2>

        <div class="mt-3 flex flex-wrap gap-2">
            @forelse ($roles as $role)
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm font-semibold text-slate-800">
                    {{ $role->name }}
                    <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-bold text-slate-500">{{ $role->permissions->count() }} {{ \Illuminate\Support\Str::plural('permission', $role->permissions->count()) }}</span>
                </span>
            @empty
                <span class="text-sm text-slate-500">No roles assigned.</span>
            @endforelse
        </div>

        @if ($grouped->isNotEmpty())
            <h2 class="mt-6 text-sm font-semibold text-slate-900">What you can do</h2>
            <p class="mt-0.5 text-xs text-slate-500">Read only. Open an area to see what it allows. Ask an administrator if you need different access.</p>

            <div class="mt-3 space-y-2">
                @foreach ($grouped as $area => $permissions)
                    <details class="group rounded-xl border border-slate-200">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-4 py-3 hover:bg-slate-50">
                            <span class="text-sm font-semibold text-slate-800">{{ $area }}</span>
                            <span class="flex items-center gap-3">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-500">{{ $permissions->count() }}</span>
                                <svg class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </span>
                        </summary>
                        <ul class="space-y-1.5 border-t border-slate-100 px-4 py-3 text-sm text-slate-700">
                            @foreach ($permissions as $permission)
                                <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-slate-400"></span><span>{{ $permission->description ?: $permission->slug }}</span></li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
(function () {
    var input = document.getElementById('photo-input');
    if (!input) return;
    var form = document.getElementById('photo-form');
    var busy = document.getElementById('photo-busy');
    var error = document.getElementById('photo-error');
    var MAX = 2 * 1024 * 1024;
    var TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    function fail(message) {
        error.textContent = message;
        error.classList.remove('hidden');
        input.value = '';
    }

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;
        error.classList.add('hidden');
        if (TYPES.indexOf(file.type) === -1) return fail('Use a JPG, PNG or WebP picture.');
        if (file.size > MAX) return fail('The picture must be 2 MB or smaller.');
        busy.classList.remove('hidden');
        busy.classList.add('flex');
        form.submit();
    });
})();
</script>
@endsection
