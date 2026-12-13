<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Gallery;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            ['Pemesanan', 'Bagaimana cara memesan?', 'Pilih produk, tentukan ukuran dan warna, masukkan ke Bag, lalu lanjut ke Checkout. Anda perlu masuk dan memverifikasi email terlebih dahulu.'],
            ['Pemesanan', 'Apakah saya bisa mengubah pesanan setelah dibayar?', 'Hubungi kami lewat WhatsApp secepatnya. Pesanan yang belum dikemas masih dapat kami bantu ubah.'],
            ['Pembayaran', 'Metode pembayaran apa saja yang tersedia?', 'Pembayaran diproses melalui Midtrans, sehingga Anda dapat memakai transfer bank virtual account, e-wallet, atau kartu sesuai pilihan yang tersedia.'],
            ['Pembayaran', 'Berapa lama batas waktu pembayaran?', 'Pesanan yang belum dibayar akan kedaluwarsa otomatis dan stok dikembalikan.'],
            ['Pengiriman', 'Berapa lama pesanan dikemas?', 'Pesanan dikemas maksimal 2 hari kerja setelah pembayaran diterima.'],
            ['Pengiriman', 'Bagaimana cara melacak pesanan?', 'Buka menu My Orders untuk melihat tahapan pesanan dan nomor resi setelah barang dikirim.'],
            ['Produk', 'Bagaimana memilih ukuran yang tepat?', 'Lihat Size Guide pada halaman produk. Jika ragu, tanyakan lewat tombol WhatsApp pada halaman produk.'],
            ['Produk', 'Bagaimana merawat produk?', 'Panduan perawatan tersedia pada setiap halaman produk.'],
        ];

        foreach ($faqs as $i => [$kelompok, $q, $a]) {
            Faq::firstOrCreate(['question' => $q], [
                'kelompok' => $kelompok, 'answer' => $a, 'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }

        $galleries = [
            ['Koleksi Terbaru', 'images/placeholders/gallery-1.svg', 'Foto produk koleksi terbaru.'],
            ['Proses Produksi', 'images/placeholders/gallery-2.svg', 'Dokumentasi proses pembuatan.'],
            ['Pengemasan', 'images/placeholders/gallery-3.svg', 'Setiap pesanan dikemas dan diperiksa satu per satu.'],
            ['Di Balik Toko', 'images/placeholders/gallery-4.svg', 'Suasana dapur kerja kami.'],
        ];

        foreach ($galleries as $i => [$title, $path, $desc]) {
            Gallery::firstOrCreate(['title' => $title], [
                'image_path' => $path, 'description' => $desc, 'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }

        $testimonials = [
            ['Rina A.', 'Ukurannya pas dan barangnya persis seperti di foto. Dikemas rapi sekali.'],
            ['Dewi S.', 'Admin responsif lewat WhatsApp, membantu memilih ukuran. Pasti pesan lagi.'],
            ['Maya P.', 'Bahannya nyaman dipakai seharian dan warnanya cantik.'],
            ['Intan R.', 'Proses pesan sampai terima barang cepat dan jelas, status pesanan mudah dilacak.'],
        ];

        foreach ($testimonials as [$name, $content]) {
            Testimonial::firstOrCreate(['customer_name' => $name], ['content' => $content, 'is_active' => true]);
        }
    }
}
