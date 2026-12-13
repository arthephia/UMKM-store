# Phase 2 — Storefront UI

> **Status pengujian:** belum dijalankan (lingkungan pembuat tidak punya PHP/npm). Jalankan langkah di bawah dan
> `php artisan test` lalu laporkan hasilnya.

## 1. Langkah pemasangan (di atas Phase 1)

```powershell
# 1. Paket font display (Cormorant Garamond, sesuai Figma)
npm install @fontsource/cormorant-garamond

# 2. Salin isi folder ini ke project (menimpa file yang sama):
#    app/  config/  database/  resources/  routes/  tests/  tailwind.config.js
robocopy "C:\temp\umkm-storefront" "C:\path\ke\project-laravel" /E /XD docs

# 3. routes/web.php:
#    - HAPUS rute bawaan:  Route::get('/', function () { return view('welcome'); });
#    - TAMBAHKAN di bagian atas setelah use:  require __DIR__.'/storefront.php';
#    (rute Breeze: dashboard, profile, require auth.php — biarkan)

# 4. Migrasi baru + build + tes
php artisan migrate
npm run build
php artisan test
php artisan serve
```

Lihat tampilan persis warna Figma (opsional): `php artisan store:theme common`
Kembali ke default spesifikasi: `php artisan store:theme editorial-forest`
Daftar preset: `php artisan store:theme`

## 2. Halaman

| URL | Isi |
|---|---|
| `/` | Hero, 3 brand pillars, kategori, The Considered Collection (produk unggulan), A Little About Us, In Good Company (testimoni dari DB) |
| `/shop` | Pencarian, sortir, filter kategori / harga / In Stock — semuanya query database, paginasi 9 |
| `/products/{slug}` | Galeri + thumbnail, video produk (modal), pilihan warna/ukuran → SKU & stok, Ask on WhatsApp, detail, produk terkait |
| `/bag` | Daftar item keranjang (baca saja), ringkasan, empty state |
| `/our-story`, `/gallery`, `/faq` | Dari `store_settings`, `galleries`, `faqs` (FAQ dikelompokkan, galeri dengan lightbox) |

Header (announcement bar dari Store Settings, Shop → Home, Collections → katalog, Search, Account, Bag(n), menu mobile)
dan footer (identitas toko, kontak, WhatsApp, sosial media, akses Admin).
Admin Dashboard dan pengelolaan toko dijelaskan di [PHASE5-README.md](./PHASE5-README.md).

## 3. Keputusan desain yang perlu persetujuan

1. **Font judul Cormorant Garamond** (dari Figma) selain Inter. Spesifikasi menyebut Inter; Figma memakai serif untuk judul.
   Pilihan "Inter saja" tersedia di `config/theme.php` (`inter-only`).
2. **Palet default tetap spesifikasi** (Editorial Forest `#1C1E1B / #2D4233`). Warna Figma sedikit berbeda
   (`#252A26 / #435747 / #EAEDE6`) dan tersedia sebagai preset ke-4 `common`.
3. **Navigasi** mengikuti spesifikasi (Shop, Our Story, Gallery, FAQ; Search, My Orders, Bag, Profile/Login),
   bukan menu Figma (Collections, Reviews). Gaya visual mengikuti Figma.
4. **Teks merek** (3 pilar) tersimpan di kolom baru `store_settings.brand_pillars` (migration 000010) dengan
   cadangan di `config/storefront.php`. Form edit tersedia di Admin → Store settings.
5. **Tidak dibuat (tidak ada di spesifikasi / tanpa data):** rating bintang & ulasan, banner promo "WELCOME10",
   filter material, pajak di ringkasan bag.
6. **Gambar Figma tidak diunduh**. Foto hero/produk berasal dari database/placeholder lokal; unggah foto melalui
   Admin → Store settings atau form produk, atau isi path gambar di seeder.
7. Judul hero memakai ukuran 56px (Figma 72px) karena `hero_title` berupa kalimat panjang yang diisi klien.

## 4. Yang SENGAJA belum ada (fase berikutnya)

Add to Bag, Quick View, tombol +/− dan Remove di bag, cart merge, tombol Continue to checkout,
estimasi ongkir → Phase 3 / 6. Tidak ada tombol palsu: elemen tersebut belum ditampilkan.
Pencarian/sortir/filter/pilihan varian/WhatsApp sudah berfungsi sekarang karena halamannya tidak masuk akal tanpa itu;
Phase 3 menambah Quick View, keranjang, dan pengujiannya.
