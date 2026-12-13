<?php

use App\Http\Controllers\BagController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
 | Rute storefront publik (Phase 2). Dimuat dari routes/web.php:
 |     require __DIR__.'/storefront.php';
 | Rute root storefront menggantikan halaman welcome bawaan Laravel.
 */
Route::get('/', HomeController::class)->name('home');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/products/{produk:slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/bag', [BagController::class, 'index'])->name('bag.index');
Route::post('/midtrans/notifications', MidtransWebhookController::class)->name('midtrans.notifications');

Route::get('/our-story', [PageController::class, 'story'])->name('story');
Route::get('/gallery', [PageController::class, 'gallery'])->name('gallery');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');

// Keranjang (Phase 3). Kepemilikan baris dicek di CartService; throttle melindungi dari penyalahgunaan.
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/bag/items', [\App\Http\Controllers\CartItemController::class, 'store'])->name('bag.items.store');
    Route::patch('/bag/items/{cart}', [\App\Http\Controllers\CartItemController::class, 'update'])->name('bag.items.update');
    Route::delete('/bag/items/{cart}', [\App\Http\Controllers\CartItemController::class, 'destroy'])->name('bag.items.destroy');
});
