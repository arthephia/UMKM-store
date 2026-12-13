<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Aman dijalankan berulang: semua seeder memakai firstOrCreate/updateOrCreate
 * dan TIDAK menimpa perubahan yang dibuat admin (stok, pengaturan toko, dll).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SampleUserSeeder::class,
            StoreSettingSeeder::class,
            CatalogSeeder::class,
            ContentSeeder::class,
            ShippingRateSeeder::class,
        ]);
    }
}
