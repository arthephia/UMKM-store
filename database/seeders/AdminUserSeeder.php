<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $configuredEmail = (string) config('demo.admin_email');
        $configuredPassword = (string) config('demo.admin_password');

        $admin = User::where('role', User::ROLE_ADMIN)->first()
            ?? User::where('email', $configuredEmail)->first()
            ?? new User();
        $isNew = ! $admin->exists;

        if ($isNew) {
            $admin->name = config('demo.admin_name');
            $admin->email = $configuredEmail;
            $password = $configuredPassword ?: Str::random(16);
            $admin->password = $password; // di-hash oleh cast 'hashed'

            if (! $configuredPassword) {
                $this->command?->warn("Password admin acak (catat sekarang, tidak ditampilkan lagi): {$password}");
            }
        }

        // Sinkronkan email/password dari .env untuk admin yang sudah ada.
        $admin->forceFill([
            'name' => config('demo.admin_name'),
            'email' => $configuredEmail,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        if (! $isNew && $configuredPassword && ! Hash::check($configuredPassword, $admin->password)) {
            $admin->forceFill(['password' => $configuredPassword])->save();
        }

        $this->command?->info("Admin: {$admin->email}");
    }
}
