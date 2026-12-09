@props(['user', 'size' => null])
@php
    $photo = auth()->id() === $user->id ? $user->profilePhotoUrl() : null;
    $initial = strtoupper(mb_substr($user->name, 0, 1));
@endphp
@if ($photo)
    <a href="{{ route('profile.show') }}" aria-label="{{ $user->name }}" title="My Profile">
        <img src="{{ $photo }}" alt="{{ $user->name }}" class="oy-avatar oy-avatar-round object-cover" style="{{ $size ? "width:{$size}px;height:{$size}px;" : '' }}">
    </a>
@else
    <a href="{{ route('profile.show') }}" class="oy-avatar oy-avatar-round" aria-label="{{ $user->name }}" title="My Profile" style="{{ $size ? "width:{$size}px;height:{$size}px;" : '' }}">{{ $initial }}</a>
@endif
