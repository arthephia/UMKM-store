<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Cek apakah email sudah pernah didaftarkan tapi BELUM terverifikasi
        $unverifiedUser = User::where('email', strtolower($request->email))
            ->whereNull('email_verified_at')
            ->first();

        // 2. Jika ada dan belum terverifikasi, hapus akun lama beserta relasinya (misal keranjang/alamat)
        if ($unverifiedUser) {
            $unverifiedUser->delete();
        }

        // 3. Jalankan validasi seperti biasa (akun yang SUDAH terverifikasi tetap akan ditolak)
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // 4. Buat akun baru dan kirim email verifikasi
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}