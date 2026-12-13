<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /** Pola stok bergilir: ada yang banyak, menipis (<= alert_at), dan habis. */
    private array $stokPattern = [24, 12, 6, 3, 0, 18, 9, 2, 15, 4];

    public function run(): void
    {
        $kategori = [];
        foreach ([
            'hijab-scarf' => 'Hijab & Scarf',
            'atasan' => 'Atasan',
            'bawahan' => 'Bawahan',
            'tas-aksesoris' => 'Tas & Aksesoris',
            'home-craft' => 'Home & Craft',
        ] as $slug => $nama) {
            $kategori[$slug] = Kategori::firstOrCreate(
                ['slug' => $slug],
                ['nama_kategori' => $nama, 'status' => 'aktif']
            );
        }

        $info = [
            'hijab-scarf' => [
                'bahan' => 'Bahan ringan, jatuh, dan tidak mudah kusut.',
                'perawatan' => "Cuci tangan dengan air dingin.\nJangan diperas, jemur di tempat teduh.\nSetrika suhu rendah.",
                'size' => 'Ukuran tertera pada nama varian. Toleransi ±1–2 cm.',
            ],
            'atasan' => [
                'bahan' => 'Bahan adem dan nyaman, cocok untuk aktivitas harian.',
                'perawatan' => "Cuci terpisah warna gelap dan terang.\nHindari pemutih.\nSetrika suhu sedang dari sisi dalam.",
                'size' => "S: LD 98 cm, P 62 cm\nM: LD 102 cm, P 64 cm\nL: LD 106 cm, P 66 cm\nXL: LD 110 cm, P 68 cm",
            ],
            'bawahan' => [
                'bahan' => 'Bahan jatuh dengan karet pinggang yang nyaman.',
                'perawatan' => "Cuci dengan air dingin.\nJangan dikeringkan dengan mesin.\nSetrika suhu rendah.",
                'size' => "All Size: lingkar pinggang 62–100 cm, panjang 92 cm.\nS/M/L: lihat ukuran pada varian.",
            ],
            'tas-aksesoris' => [
                'bahan' => 'Bahan kuat dengan jahitan rapat.',
                'perawatan' => "Lap dengan kain lembap.\nHindari paparan air berlebih.\nSimpan di tempat kering.",
                'size' => 'Ukuran standar, detail dimensi tercantum pada deskripsi.',
            ],
            'home-craft' => [
                'bahan' => 'Dibuat dari bahan alami pilihan.',
                'perawatan' => "Bersihkan dengan kain kering.\nHindari sinar matahari langsung.",
                'size' => 'M: ±25 cm, L: ±32 cm (dapat berbeda sedikit karena dibuat manual).',
            ],
        ];

        // [kategori, prefix, nama, harga, berat(g), unggulan, status, ukuran[], warna[]]
        $produk = [
            ['hijab-scarf', 'HJB', 'Pashmina Voile Premium', 89000, 120, true, 'aktif', ['All Size'], ['Sand', 'Sage', 'Black', 'Clay']],
            ['hijab-scarf', 'HJB', 'Segi Empat Satin Silk', 75000, 90, true, 'aktif', ['110 cm'], ['Cream', 'Navy', 'Olive']],
            ['hijab-scarf', 'HJB', 'Bergo Instan Jersey', 65000, 150, false, 'aktif', ['S', 'M', 'L'], ['Black', 'Sand']],
            ['atasan', 'ATS', 'Blouse Linen Oversize', 215000, 300, true, 'aktif', ['S', 'M', 'L', 'XL'], ['Cream', 'Sage']],
            ['atasan', 'ATS', 'Kemeja Katun Basic', 185000, 280, false, 'aktif', ['M', 'L', 'XL'], ['Navy', 'Cream']],
            ['atasan', 'ATS', 'Tunik Rayon Harian', 165000, 320, false, 'nonaktif', ['All Size'], ['Clay', 'Olive']],
            ['bawahan', 'BWH', 'Kulot Crinkle Airflow', 145000, 350, true, 'aktif', ['All Size'], ['Black', 'Sand', 'Charcoal']],
            ['bawahan', 'BWH', 'Rok Plisket Panjang', 135000, 300, false, 'aktif', ['S', 'M', 'L'], ['Navy', 'Olive']],
            ['tas-aksesoris', 'TAS', 'Tote Bag Kanvas', 125000, 400, true, 'aktif', ['All Size'], ['Sand', 'Charcoal']],
            ['tas-aksesoris', 'TAS', 'Pouch Anyaman Mini', 79000, 150, false, 'aktif', ['All Size'], ['Clay']],
            ['home-craft', 'HOM', 'Keranjang Anyaman Serbaguna', 99000, 600, false, 'aktif', ['M', 'L'], ['Natural']],
            ['home-craft', 'HOM', 'Lilin Aromaterapi Soy', 69000, 250, false, 'aktif', ['100 ml'], ['Vanilla', 'Sandalwood']],
        ];

        $stokIndex = 0;

        foreach ($produk as $i => [$kat, $prefix, $nama, $harga, $berat, $featured, $status, $ukuranList, $warnaList]) {
            $n = $i + 1;
            $slug = Str::slug($nama);

            $p = Produk::firstOrCreate(['slug' => $slug], [
                'kategori_id' => $kategori[$kat]->id,
                'nama_produk' => $nama,
                'harga' => $harga,
                'berat' => $berat,
                'gambar_utama' => 'images/placeholders/product-'.(($n % 6) + 1).'.svg',
                'video_url' => null,
                'deskripsi' => "{$nama} dengan potongan sederhana dan bahan yang nyaman. Dipilih agar mudah dipadukan untuk pemakaian sehari-hari.",
                'bahan' => $info[$kat]['bahan'],
                'perawatan' => $info[$kat]['perawatan'],
                'size_guide' => $info[$kat]['size'],
                'is_featured' => $featured,
                'status' => $status,
            ]);

            foreach ([0, 1, 2] as $k) {
                $p->images()->firstOrCreate(
                    ['image_path' => 'images/placeholders/product-'.((($n + $k) % 6) + 1).'.svg'],
                    ['sort_order' => $k]
                );
            }

            foreach ($ukuranList as $ukuran) {
                foreach ($warnaList as $warna) {
                    $sku = sprintf('%s-%02d-%s-%s', $prefix, $n, $this->code($ukuran), $this->code($warna));

                    $p->varians()->firstOrCreate(['sku' => $sku], [
                        'ukuran' => $ukuran,
                        'warna' => $warna,
                        'stok' => $this->stokPattern[$stokIndex++ % count($this->stokPattern)],
                        'alert_at' => 5,
                    ]);
                }
            }
        }
    }

    private function code(string $value): string
    {
        return strtoupper(Str::substr(Str::slug($value, ''), 0, 3));
    }
}
