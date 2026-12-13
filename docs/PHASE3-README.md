# Phase 3 — Storefront Functionality

> **Status pengujian:** belum dijalankan (lingkungan pembuat tidak punya PHP/npm). Jalankan dan laporkan hasilnya.

## 1. Pemasangan (di atas Phase 2)

```powershell
# Salin isi folder ini ke project (menimpa file yang sama), tanpa folder docs:
robocopy "C:\temp\umkm-storefront" "C:\path\ke\project-laravel" /E /XD docs

# Tidak ada migration baru di Phase 3.
npm run build        # app.js berubah (komponen Alpine variant-picker)
php artisan test
```

Catatan: `resources/js/app.js` menggantikan versi Breeze (menambah dua komponen Alpine; `bootstrap.js` tetap dipakai).

## 2. Yang berfungsi

| Fitur | Perilaku |
|---|---|
| Pencarian / sortir / filter | Query database (dari Phase 2): nama, deskripsi, bahan, SKU; kategori; harga min/maks; In Stock; 4 jenis sortir; paginasi |
| Varian | Warna & ukuran menentukan SKU dan stok; opsi tanpa stok dicoret; kombinasi tak ada pindah ke varian terdekat |
| Add to Bag | Nonaktif sampai varian dipilih dan stok > 0. Server memvalidasi ulang: varian ada, produk & kategori aktif, stok (termasuk jumlah gabungan dengan isi tas), maks 99 |
| Bag | Tombol − / +, Remove, peringatan stok; varian yang sama tidak pernah terduplikasi (unique `owner_key + varian`) |
| Quick View | Modal dari kartu produk (beranda & /shop): pilih varian, Add to Bag, link detail, WhatsApp |
| WhatsApp | Pesan otomatis berisi nama produk + varian + SKU (halaman produk & Quick View); dari /bag berisi daftar isi tas |
| Cart merge | Saat login/registrasi: keranjang `session_id` dipindah ke `user_id`, varian sama digabung, dibatasi stok terbaru, item tak tersedia dibuang, keranjang guest dihapus |
| Keamanan | Baris keranjang hanya bisa diubah pemiliknya (404 bila bukan), CSRF, throttle 60/menit, Form Request, transaksi + `lockForUpdate` pada stok |

## 3. Catatan teknis

- **Cart merge & ID sesi:** `SessionGuard::login()` mengganti ID sesi *sebelum* event `Login`. Karena itu ID sesi guest
  direkam pada event `Attempting` (login) / `Registered` (registrasi) di `AppServiceProvider`, lalu dipakai saat `Login`.
- **Tes guest:** klien tes Laravel tidak membawa cookie sesi antar-request, jadi alur guest lintas request diuji lewat
  service dengan ID sesi eksplisit, dan alur HTTP lewat pengguna login. Perlu diuji manual di browser:
  tambah ke tas sebagai tamu → login → isi tas ikut pindah.
- Tampilan opsi varian dirender oleh Alpine (butuh JavaScript); validasi akhir tetap di server.

## 4. Berkas utama

`app/Services/CartService.php`, `app/Http/Controllers/CartItemController.php`, `app/Http/Requests/{Store,Update}CartItemRequest.php`,
`app/Providers/AppServiceProvider.php`, `routes/storefront.php`, `resources/js/{app,variant-picker}.js`,
`resources/views/components/store/{variant-options,variant-status,add-to-bag,quick-view,flash,product-card}.blade.php`,
`resources/views/{products/show,bag/index}.blade.php`, `tests/Feature/CartTest.php`.

## 5. Fitur fase lanjutan

Checkout, estimasi ongkir, riwayat pesanan, dan pembayaran Midtrans telah ditambahkan setelah Phase 3.
Lihat [CHECKOUT-PAYMENTS.md](./CHECKOUT-PAYMENTS.md) untuk konfigurasi tarif dan webhook.

Halaman login/registrasi bergaya storefront masih menjadi pekerjaan lanjutan.
