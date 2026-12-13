# Phase 1 — Foundation

> **Status pengujian: belum ada yang dijalankan.** Lingkungan tempat file ini dibuat tidak memiliki PHP,
> Composer, maupun akses internet, jadi Laravel tidak bisa di-install dan migration/seeder/test belum dieksekusi.
> Semua file ditulis untuk Laravel 12 + PHP 8.3 + Breeze Blade, dan harus Anda jalankan sendiri
> (langkah di bawah). Mohon laporkan error apa pun yang muncul; saya perbaiki sebelum Phase 2.

## 1. Instalasi

```bash
# 1. Buat project Laravel baru
composer create-project laravel/laravel umkm-storefront
cd umkm-storefront

# 2. Breeze (Blade + Alpine + Tailwind v3 + Vite)
composer require laravel/breeze --dev
php artisan breeze:install blade      # pilih: dark mode = no, testing = PHPUnit

# 3. Dependensi tambahan
composer require midtrans/midtrans-php
npm install @fontsource-variable/inter

# 4. Salin isi folder ini ke project (menimpa file bila sudah ada):
#    app/  config/  database/  public/  resources/css/app.css  tailwind.config.js  tests/
#    (docs/ hanya referensi — jangan disalin)

# 5. Edit manual
#    - bootstrap/app.php  -> lihat docs/bootstrap-app.php.snippet (alias middleware 'admin')
#    - .env               -> lihat docs/env.example.snippet (MySQL, akun demo)

# 6. Database MySQL (utf8mb4_unicode_ci)
mysql -u root -p -e "CREATE DATABASE umkm_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
#    config/database.php (bagian mysql) sudah memakai utf8mb4 + utf8mb4_unicode_ci secara default.

# 7. Jalankan
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan test --filter=FoundationTest
```

Catatan Breeze: `app/Models/User.php` dan `AppServiceProvider.php` dari folder ini **menggantikan** versi bawaan.
`bootstrap/providers.php` Laravel 11/12 sudah otomatis memuat `AppServiceProvider`.

## 2. File yang dibuat

| Area | File |
|---|---|
| Migrations (9) | `database/migrations/2026_11_26_0000{01..09}_*.php` |
| Models (16) | `User, UserAddress, StoreSetting, Kategori, Produk, ProductImage, VarianProduk, BarangMasuk, BarangKeluar, Cart, Order, OrderItem, ShippingRate, Faq, Gallery, Testimonial` |
| Middleware | `app/Http/Middleware/EnsureUserIsAdmin.php` |
| Support | `app/Support/Media.php` (URL gambar upload/aset lokal/placeholder) |
| Provider | `app/Providers/AppServiceProvider.php` (share `$store` ke semua view) |
| Config | `config/theme.php` (3 preset + tipografi), `config/demo.php` (akun demo) |
| Frontend | `tailwind.config.js`, `resources/css/app.css` (CSS variables) |
| Seeders (7) | `DatabaseSeeder, AdminUser, SampleUser, StoreSetting, Catalog, Content, ShippingRate` |
| Aset | `public/images/placeholders/*.svg` (13 placeholder lokal, tanpa URL eksternal) |
| Test | `tests/Feature/FoundationTest.php` (7 test: middleware admin, mass-assignment role, seeder idempoten, tema) |

## 3. Penyimpangan / tambahan dari spesifikasi (mohon disetujui)

1. **Kolom tambahan `store_settings`:** `hero_title`, `about_image`, `theme_preset`, `social_media` (json), `operational_info` — dibutuhkan oleh homepage dan Store Settings.
2. **Kolom tambahan `orders`:** `nama_penerima`, `phone_penerima` (penerima bisa beda dengan pembeli), `berat_total`, `stock_restored_at` (penanda idempotensi pengembalian stok).
3. **Kolom tambahan `order_items`:** `gambar` (snapshot thumbnail), `is_packed`, `packed_at` (packing checklist).
4. **Kolom tambahan `barang_masuks/keluars`:** `user_id`, `sumber` (`manual|order|order_batal`), `order_id` — agar reservasi/pengembalian stok order tercatat di riwayat mutasi.
5. **Kolom tambahan `carts`:** `owner_key` + unique `(owner_key, varian_produk_id)`, karena UNIQUE MySQL tidak memperlakukan `NULL` sebagai sama.
6. **Kolom tambahan `faqs`:** `kelompok` (pengelompokan pertanyaan).
7. **Tabel baru `shipping_rates`:** tarif ongkir manual yang dapat diatur admin (provinsi / kurir / layanan / tarif per kg / minimum).
8. **`users.role` tidak mass-assignable** (tidak ada di `$fillable`), supaya tidak bisa dinaikkan lewat form.
9. **Kategori → produk memakai `restrictOnDelete`**, sehingga kategori yang masih dipakai tidak bisa terhapus.
10. **Soft delete hanya pada `produks`**; `order_items` menyimpan snapshot dan `varian_produk_id` nullable (`nullOnDelete`).
11. **Seeder idempoten:** data katalog/stok dan pengaturan toko tidak di-reset saat `db:seed` diulang; akun admin disinkronkan dengan `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD`.
12. **Password demo:** dari `.env` (`ADMIN_PASSWORD`, `DEMO_USER_PASSWORD`); bila kosong, dibuat acak dan ditampilkan sekali di console.
13. **Tipografi:** hanya Inter yang di-bundle (`@fontsource-variable/inter`, tanpa CDN); opsi lain memakai font sistem.

## 4. Keputusan alur (berlaku Phase 5–6)

- Stok **direservasi saat order dibuat** (`lockForUpdate`) dan dikembalikan **satu kali** bila pembayaran gagal/kedaluwarsa/dibatalkan (`stock_restored_at`).
- Tahap tracking "Confirmed" hanya muncul setelah `payment_status = paid` (lihat `Order::trackingStep()`).
- Transisi status: `pending → processing → shipped → completed`; `cancelled` dari `pending`/`processing` (lihat `Order::TRANSITIONS`).

## 5. Tahapan lanjutan

Layout/halaman storefront (Phase 2), filter/cart/WhatsApp (3), halaman auth + alamat + riwayat order (4),
checkout/Midtrans/webhook/ongkir (6), pengujian lanjutan & dokumentasi akhir (7).
Panel admin tahap inti tersedia di [PHASE5-README.md](./PHASE5-README.md), termasuk ringkasan,
produk, kategori, pesanan, inventaris, dan pengaturan toko.
