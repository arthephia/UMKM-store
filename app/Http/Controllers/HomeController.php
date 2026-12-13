<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $with = ['kategori:id,nama_kategori,slug', 'varians:id,produk_id,ukuran,warna,sku,stok,alert_at'];

        return view('home', [
            'kategoris' => Kategori::aktif()->orderBy('nama_kategori')->limit(8)->get(),
            'featured' => Produk::tampil()->featured()->with($with)->withSum('varians as total_stok', 'stok')
                ->latest('id')->limit(4)->get(),
            'testimonials' => Testimonial::active()->latest('id')->limit(6)->get(),
        ]);
    }
}
