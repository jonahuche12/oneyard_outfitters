@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="mx-auto max-w-7xl space-y-5 px-3 py-4 sm:space-y-6 sm:px-6 sm:py-8 lg:px-8">

    {{-- Identity and profile picture --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 px-4 py-5 text-white sm:px-6 sm:py-7">
            <div class="flex flex-col items-center gap-4 text-center sm:flex-row sm:gap-6 sm:text-left">

                <div class="relative shrink-0">
                    <div class="rounded-full ring-4 ring-white/15">
                        <x-ui.avatar :user="$user" :size="104" />
                    </div>

                    <form id="photo-form" method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="contents">
                        @csrf
                        <input id="photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="peer sr-only">
                        <label for="photo-input" id="photo-pick" title="{{ $user->profile_photo_path ? 'Change picture' : 'Add picture' }}"
                               class="absolute bottom-0 right-0 flex h-10 w-10 cursor-pointer items-center justify-center rounded-full border-2 border-slate-900 bg-white text-indigo-700 shadow-sm transition hover:bg-indigo-50 peer-focus-visible:ring-2 peer-focus-visible:ring-white/70">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><circle cx="12" cy="13" r="3.5"/></svg>
                            <span class="sr-only">{{ $user->profile_photo_path ? 'Change profile picture' : 'Add profile picture' }}</span>
                        </label>
                    </form>

                    <div id="photo-busy" class="absolute inset-0 hidden items-center justify-center rounded-full bg-slate-950/60" role="status" aria-live="polite">
                        <svg class="h-6 w-6 animate-spin text-white" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span class="sr-only">Uploading picture</span>
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></svg>
                            My profile
                        </span>
                        <span class="rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 ring-inset sm:text-xs {{ $user->is_active ? 'bg-emerald-400/15 text-emerald-300 ring-emerald-400/30' : 'bg-rose-400/15 text-rose-300 ring-rose-400/30' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>

                    <h1 class="mt-3 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $user->name }}</h1>

                    <div class="mt-2 space-y-1 text-xs text-slate-300 sm:text-sm">
                        <p class="flex items-center justify-center gap-2 break-all sm:justify-start">
                            <svg class="h-4 w-4 shrink-0 text-cyan-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <span>{{ $user->email }}</span>
                        </p>
                        @if ($user->phone)
                            <p class="flex items-center justify-center gap-2 sm:justify-start">
                                <svg class="h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/></svg>
                                <span>{{ $user->phone }}</span>
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Profile picture controls --}}
        <div class="bg-slate-50 p-3 sm:p-4">
            <div class="flex min-w-0 items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-3 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><circle cx="12" cy="13" r="3.5"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-bold text-slate-900">Profile picture</h2>
                    <p class="mt-1 text-xs leading-relaxed text-slate-600">JPG, PNG or WebP, up to 2 MB. Only you see your picture; others see your initial.</p>

                    <p id="photo-error" class="mt-3 hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-800" role="alert"></p>

                    <div class="mt-3 grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
                        <label for="photo-input" class="oy-btn oy-btn-primary w-full cursor-pointer justify-center sm:w-auto">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                            {{ $user->profile_photo_path ? 'Change picture' : 'Add picture' }}
                        </label>

                        @if ($user->profile_photo_path)
                            <form method="POST" action="{{ route('profile.photo.destroy') }}" class="min-w-0" data-submit-spinner>
                                @csrf @method('DELETE')
                                <button type="submit" data-loading-text="Removing..." class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-rose-50 px-4 text-xs font-semibold text-rose-800 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300 sm:w-auto">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6"/><path d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>
                                    Remove picture
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Roles and permissions --}}
    <div class="grid gap-5 sm:gap-6 {{ $grouped->isNotEmpty() ? 'lg:grid-cols-3' : '' }}">

        <section class="self-start overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50 px-4 py-4 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold text-slate-900 sm:text-lg">Your roles</h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Roles assigned to your account</p>
                </div>
                <span class="shrink-0 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-800 ring-1 ring-inset ring-indigo-100">{{ $roles->count() }}</span>
            </div>

            <div class="p-3 sm:p-5">
                @if ($roles->isEmpty())
                    <div class="rounded-xl border border-dashed border-indigo-200 bg-indigo-50/40 px-4 py-8 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-100 text-indigo-800">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/></svg>
                        </span>
                        <p class="mt-3 text-sm font-bold text-slate-700">No roles assigned.</p>
                    </div>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach ($roles as $role)
                            <span class="inline-flex min-w-0 max-w-full items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-800">
                                <span class="min-w-0 break-words">{{ $role->name }}</span>
                                <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[11px] font-bold text-indigo-800 ring-1 ring-inset ring-indigo-100">{{ $role->permissions->count() }} {{ \Illuminate\Support\Str::plural('permission', $role->permissions->count()) }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($grouped->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-emerald-50 px-4 py-4 sm:px-6">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 1 1-7.8 7.8 5.5 5.5 0 0 1 7.8-7.8Zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold text-slate-900 sm:text-lg">What you can do</h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Read only. Open an area to see what it allows. Ask an administrator if you need different access.</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ $grouped->count() }} {{ \Illuminate\Support\Str::plural('area', $grouped->count()) }}</span>
                </div>

                <div class="space-y-2 p-3 sm:p-5">
                    @foreach ($grouped as $area => $permissions)
                        <details class="group overflow-hidden rounded-xl border border-slate-200 bg-white open:border-emerald-200">
                            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500 [&::-webkit-details-marker]:hidden">
                                <span class="min-w-0 break-words text-sm font-semibold text-slate-800">{{ $area }}</span>
                                <span class="flex shrink-0 items-center gap-3">
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ $permissions->count() }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('permission', $permissions->count()) }}</span></span>
                                    <svg class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </span>
                            </summary>
                            <ul class="grid gap-x-4 gap-y-2 border-t border-slate-100 bg-emerald-50/30 px-4 py-3 text-sm text-slate-700 sm:grid-cols-2">
                                @foreach ($permissions as $permission)
                                    <li class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                        <span class="min-w-0 break-words">{{ $permission->description ?: $permission->slug }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </div>
            </section>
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

    // Back/forward cache: never leave the upload spinner stuck on screen.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            busy.classList.add('hidden');
            busy.classList.remove('flex');
            input.value = '';
        }
    });
})();
</script>
@endsection