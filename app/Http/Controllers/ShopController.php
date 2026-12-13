<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:terbaru,price_asc,price_desc,harga-asc,harga-desc,nama'],
            'min' => ['nullable', 'integer', 'min:0'],
            'max' => ['nullable', 'integer', 'min:0'],
            'stok' => ['nullable', 'in:0,1,true,false'],
        ]);

        $q = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'terbaru');
        $sorts = [
            'terbaru' => 'Newest',
            'price_asc' => 'Price: Low to High',
            'price_desc' => 'Price: High to Low',
            'nama' => 'Name',
        ];
        $sort = array_key_exists($sort, $sorts) ? $sort : 'terbaru';

        $filters = [
            'min' => $request->integer('min'),
            'max' => $request->integer('max'),
            'stok' => $request->boolean('stok'),
        ];

        $kategoriAktif = null;
        $kategoriTidakAda = false;
        if ($request->filled('kategori')) {
            $kategoriAktif = Kategori::aktif()->where('slug', $request->string('kategori')->toString())->first();
            $kategoriTidakAda = $kategoriAktif === null;
        }

        $produkQuery = Produk::tampil()
            ->with(['kategori:id,nama_kategori,slug', 'varians:id,produk_id,ukuran,warna,sku,stok,alert_at'])
            ->withSum('varians as total_stok', 'stok');

        if ($kategoriAktif) {
            $produkQuery->where('kategori_id', $kategoriAktif->id);
        } elseif ($kategoriTidakAda) {
            $produkQuery->whereRaw('1 = 0');
        }
        if ($q !== '') {
            $produkQuery->where(function ($query) use ($q) {
                $query->where('nama_produk', 'like', '%'.$q.'%')
                    ->orWhere('deskripsi', 'like', '%'.$q.'%')
                    ->orWhereHas('varians', fn ($variant) => $variant->where('sku', 'like', '%'.$q.'%'));
            });
        }
        if ($filters['min'] > 0) {
            $produkQuery->where('harga', '>=', $filters['min']);
        }
        if ($filters['max'] > 0) {
            $produkQuery->where('harga', '<=', $filters['max']);
        }
        if ($filters['stok']) {
            $produkQuery->whereHas('varians', fn ($variant) => $variant->where('stok', '>', 0));
        }

        match ($sort) {
            'price_asc', 'harga-asc' => $produkQuery->orderBy('harga'),
            'price_desc', 'harga-desc' => $produkQuery->orderByDesc('harga'),
            'nama' => $produkQuery->orderBy('nama_produk'),
            default => $produkQuery->latest('id'),
        };

        $produks = $produkQuery->paginate(12)->withQueryString();
        $kategoris = Kategori::aktif()
            ->withCount(['produks' => fn ($query) => $query->tampil()])
            ->orderBy('nama_kategori')
            ->get();

        $hasFilter = $q !== '' || $kategoriAktif !== null || $filters['min'] > 0
            || $filters['max'] > 0 || $filters['stok'];

        return view('shop.index', compact(
            'produks',
            'kategoris',
            'kategoriAktif',
            'q',
            'sort',
            'sorts',
            'filters',
            'hasFilter',
        ));
    }
}