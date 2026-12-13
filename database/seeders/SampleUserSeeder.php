<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SampleUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => config('demo.user_email')]);

        if (! $user->exists) {
            $user->name = config('demo.user_name');
            $password = config('demo.user_password') ?: Str::random(16);
            $user->password = $password;

            if (! config('demo.user_password')) {
                $this->command?->warn("Password user demo acak (catat sekarang): {$password}");
            }
        }

        $user->forceFill([
            'role' => User::ROLE_USER,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $addresses = [
            [
                'label' => 'Rumah', 'nama_penerima' => $user->name, 'phone' => '081234567891',
                'alamat' => 'Jl. Melati No. 12, RT 03/RW 05, Banyumanik',
                'provinsi' => 'Jawa Tengah', 'kota' => 'Semarang', 'kode_pos' => '50263', 'is_default' => true,
            ],
            [
                'label' => 'Kantor', 'nama_penerima' => $user->name, 'phone' => '081234567891',
                'alamat' => 'Jl. Jenderal Sudirman No. 88, Lantai 3',
                'provinsi' => 'DKI Jakarta', 'kota' => 'Jakarta Selatan', 'kode_pos' => '12190', 'is_default' => false,
            ],
            [
                'label' => 'Rumah Orang Tua', 'nama_penerima' => 'Ibu Sari', 'phone' => '081234567892',
                'alamat' => 'Jl. Kenanga No. 5, Kelurahan Cihapit',
                'provinsi' => 'Jawa Barat', 'kota' => 'Bandung', 'kode_pos' => '40114', 'is_default' => false,
            ],
        ];

        foreach ($addresses as $data) {
            $user->addresses()->firstOrCreate(['label' => $data['label']], $data);
        }
    }
}
