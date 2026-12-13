<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            // provinsi, kurir, layanan, tarif/kg, minimum, estimasi
            ['Jawa Tengah', 'Kurir Toko', 'Same Day', 8000, 8000, '1 hari'],
            ['*', 'JNE', 'REG', 12000, 12000, '2-4 hari'],
            ['*', 'JNE', 'YES', 22000, 22000, '1 hari'],
            ['*', 'J&T', 'EZ', 11000, 11000, '2-5 hari'],
            ['*', 'SiCepat', 'REG', 11500, 11500, '2-4 hari'],
        ];

        foreach ($rates as [$prov, $kurir, $layanan, $perKg, $min, $est]) {
            ShippingRate::firstOrCreate(
                ['provinsi' => $prov, 'kurir' => $kurir, 'layanan' => $layanan],
                ['tarif_per_kg' => $perKg, 'tarif_minimum' => $min, 'estimasi' => $est, 'is_active' => true]
            );
        }
    }
}
