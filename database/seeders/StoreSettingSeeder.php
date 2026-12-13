<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        $preset = config('theme.presets.'.config('theme.default_preset'));

        // firstOrCreate tanpa kondisi: buat baris hanya jika belum ada (tidak menimpa pengaturan admin).
        StoreSetting::query()->firstOrCreate([], [
            'store_name' => 'COMMON',
            'tagline' => 'Pilihan sehari-hari yang dibuat dengan perhatian.',
            'hero_title' => 'Dipilih dengan cermat, dibuat untuk dipakai setiap hari.',
            'hero_image' => 'images/placeholders/hero.svg',
            'about_image' => 'images/placeholders/about.svg',
            'theme_preset' => config('theme.default_preset'),
            'bg_color' => $preset['bg_color'],
            'surface_color' => $preset['surface_color'],
            'ink_color' => $preset['ink_color'],
            'accent_color' => $preset['accent_color'],
            'typography' => 'inter',
            'whatsapp_number' => '081234567890',
            'contact_email' => 'halo@tokokita.test',
            'address' => 'Jl. Contoh No. 1, Semarang, Jawa Tengah 50131',
            'social_media' => [
                'instagram' => 'https://instagram.com/tokokita',
                'tiktok' => 'https://tiktok.com/@tokokita',
                'facebook' => '',
            ],
            'announcement_text' => 'Gratis pengemasan rapi untuk setiap pesanan minggu ini.',
            'operational_info' => "Senin–Sabtu, 09.00–17.00 WIB.\nPesanan dikemas maksimal 2 hari kerja setelah pembayaran.",
            'story_content' => "Toko Kita bermula dari usaha kecil keluarga yang percaya bahwa barang yang baik tidak harus rumit.\n\nSetiap produk kami pilih dan periksa satu per satu, mulai dari bahan, jahitan, sampai cara pengemasannya, supaya yang sampai ke tangan Anda sesuai dengan yang Anda pesan.\n\nKami menjual langsung agar bisa menjawab pertanyaan Anda dengan cepat lewat WhatsApp dan menjaga kualitas dari awal sampai akhir.",
        ]);
    }
}
