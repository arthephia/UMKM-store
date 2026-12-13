# Phase 5 — Admin dashboard

Panel admin menggunakan tema Common yang sama dengan storefront dan dilindungi middleware
`auth`, `verified`, dan `admin`. Akun admin tidak memperoleh akses hanya dengan mendaftar; role
harus diberikan server-side.

## Routes

| URL | Fungsi |
|---|---|
| `/admin` | Ringkasan penjualan, pesanan, produk aktif, dan peringatan stok rendah |
| `/admin/products` | Cari, tambah, ubah, dan arsipkan produk beserta varian/gambar |
| `/admin/categories` | Tambah, ubah status/nama/slug, dan hapus kategori yang tidak digunakan |
| `/admin/orders` | Cari/filter pesanan dan buka detail |
| `/admin/orders/{order}` | Periksa pelanggan, alamat, item, checklist packing, kurir, resi, dan status |
| `/admin/inventory` | Lihat stok per varian, catat barang masuk/keluar dan audit log |
| `/admin/settings` | Ubah identitas, konten homepage, kontak, media, warna, preset, dan tipografi |

## Alur operasional

- Status pesanan hanya boleh mengikuti transisi pada `Order::TRANSITIONS`.
- Pesanan belum dibayar tidak bisa diproses atau dikirim.
- Semua item harus dicentang packed sebelum status dikirim.
- Membatalkan pesanan yang belum direstorasi mengembalikan stok dan mencatat mutasi `order_batal`.
- Mutasi manual barang keluar ditolak jika melebihi stok tersedia; perubahan stok dan audit dicatat dalam satu transaksi.
- Kategori yang masih digunakan produk tidak dapat dihapus. Produk diarsipkan dengan soft delete.
- Foto produk dan toko menerima JPG, PNG, atau WebP dan disimpan pada disk `public`.
- Perubahan warna/pengaturan toko langsung dipakai oleh CSS storefront melalui `StoreSetting`.

## Pengaturan akun admin

Setel `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env`, lalu sinkronkan akun:

```powershell
php artisan config:clear
php artisan db:seed --class=AdminUserSeeder
```

Jangan gunakan kredensial demo untuk produksi. Gunakan password unik yang kuat dan simpan `.env`
di luar version control.

## Batas cakupan

Panel ini mencakup alur operasional inti yang tersedia dari model fase sebelumnya. Checkout,
integrasi Midtrans/webhook, tarif ongkir saat checkout, serta CRUD FAQ/galeri/testimoni belum
termasuk pada implementasi ini.
