<?php

namespace App\Http\Controllers;

use App\Actions\Profile\UpdateProfilePhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $roles = $user->roles()->with('permissions')->orderBy('name')->get();
        $grouped = $roles->flatMap->permissions
            ->unique('id')
            ->sortBy('slug')
            ->groupBy(fn ($p) => ucfirst(str_replace('-', ' ', explode('.', $p->slug)[0])));

        return view('profile.show', ['user' => $user, 'roles' => $roles, 'grouped' => $grouped->sortKeys()]);
    }

    /** Owner only: always serves the logged-in user's own picture. */
    public function photo(Request $request)
    {
        $path = $request->user()->profile_photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, UpdateProfilePhoto $action): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'file']]);
        $action->set($request->user(), $request->file('photo'));

        return redirect()->route('profile.show')->with('status', 'Your profile picture was updated.');
    }

    public function destroy(Request $request, UpdateProfilePhoto $action): RedirectResponse
    {
        $action->remove($request->user());

        return redirect()->route('profile.show')->with('status', 'Your profile picture was removed.');
    }
}
