<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function show(Produk $produk): View
    {
        // Produk nonaktif atau berkategori nonaktif tidak boleh diakses publik.
        $produk->load(['kategori', 'images', 'varians' => fn ($q) => $q->orderBy('id')]);
        abort_unless($produk->status === 'aktif' && $produk->kategori?->status === 'aktif', 404);

        $with = ['kategori:id,nama_kategori,slug', 'varians:id,produk_id,ukuran,warna,sku,stok,alert_at'];

        $related = Produk::tampil()->where('id', '!=', $produk->id)
            ->where('kategori_id', $produk->kategori_id)
            ->with($with)->withSum('varians as total_stok', 'stok')
            ->latest('id')->limit(3)->get();

        if ($related->count() < 3) {
            $more = Produk::tampil()->where('id', '!=', $produk->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->with($with)->withSum('varians as total_stok', 'stok')
                ->orderByDesc('is_featured')->latest('id')
                ->limit(3 - $related->count())->get();
            $related = $related->concat($more);
        }

        return view('products.show', compact('produk', 'related'));
    }
}
