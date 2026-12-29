<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'profilePhotoUrl' => $user->foto_profil === null
                ? null
                : Storage::disk('public')->url($user->foto_profil),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previousProfilePhotoPath = $user->foto_profil;
        $profilePhoto = $request->file('foto_profil');
        $validated = $request->validated();
        unset($validated['foto_profil']);

        if ($profilePhoto !== null) {
            $profilePhotoPath = $profilePhoto->store('profile-photos', 'public');

            if (! is_string($profilePhotoPath)) {
                throw new RuntimeException('Foto profil gagal disimpan.');
            }

            $validated['foto_profil'] = $profilePhotoPath;
        }

        $user->fill($validated);
        $user->save();

        if ($profilePhoto !== null) {
            $this->deleteProfilePhoto($previousProfilePhotoPath);
        }

        return back()->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $profilePhotoPath = $user->foto_profil;

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->deleteProfilePhoto($profilePhotoPath);

        return Redirect::to('/');
    }

    private function deleteProfilePhoto(?string $path): void
    {
        if ($path === null) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Foto profil lama gagal dihapus.');
        }
    }
}
