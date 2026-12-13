<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('account.profile', [
            'user' => $user,
            'addresses' => $user->addresses()->orderByDesc('is_default')->orderBy('id')->get(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('photo')) {
            $this->deletePhoto($user);
            $user->photo = $request->file('photo')->store('avatars', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($user);
            $user->photo = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Mencegah admin menghapus akunnya sendiri lewat halaman pelanggan (risiko tidak ada admin).
        abort_if($user->isAdmin(), 403, 'Akun admin tidak dapat dihapus dari halaman ini.');

        Auth::logout();
        $this->deletePhoto($user);
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /** Hanya berkas unggahan di disk "public"; aset bawaan (images/...) dan URL tidak disentuh. */
    private function deletePhoto(User $user): void
    {
        $path = $user->photo;

        if ($path && ! str_starts_with($path, 'images/') && ! preg_match('~^https?://~i', $path)) {
            Storage::disk('public')->delete($path);
        }
    }
}