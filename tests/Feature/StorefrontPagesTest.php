<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\StoreSetting;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['demo.admin_password' => 'admin-pass-123', 'demo.user_password' => 'user-pass-123']);
        $this->seed();
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/shop', '/bag', '/our-story', '/gallery', '/faq'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_layout_uses_store_settings_and_theme_variables(): void
    {
        StoreSetting::current()->update(['store_name' => 'Hijab Nusantara', 'accent_color' => '#D9641E']);

        $this->get('/')
            ->assertSee('Hijab Nusantara')
            ->assertSee('--color-accent: #d9641e', false);
    }

    public function test_home_lists_only_active_featured_products(): void
    {
        $this->get('/')
            ->assertSee('Tote Bag Kanvas')            // unggulan & aktif
            ->assertDontSee('Tunik Rayon Harian');    // nonaktif
    }

    public function test_shop_hides_inactive_products_and_paginates(): void
    {
        $this->get('/shop')->assertDontSee('Tunik Rayon Harian');

        $this->assertSame(11, Produk::tampil()->count());
        $this->get('/shop')->assertSee('Pashmina');
        $this->get('/shop?page=2')->assertOk();
    }

    public function test_shop_filters_run_in_the_database(): void
    {
        // pencarian
        $this->get('/shop?q=Kulot')->assertSee('Kulot Crinkle Airflow')->assertDontSee('Pashmina Voile Premium');

        // kategori
        $this->get('/shop?kategori=tas-aksesoris')->assertSee('Tote Bag Kanvas')->assertDontSee('Kulot Crinkle Airflow');

        // slug kategori tidak dikenal => kosong, bukan semua produk
        $this->get('/shop?kategori=tidak-ada')->assertDontSee('Tote Bag Kanvas')->assertSee('Tidak ada produk');

        // rentang harga
        $this->get('/shop?min=200000')->assertSee('Blouse Linen Oversize')->assertDontSee('Tote Bag Kanvas');
        $this->get('/shop?max=70000')->assertSee('Bergo Instan Jersey')->assertDontSee('Blouse Linen Oversize');
    }

    public function test_shop_in_stock_filter_and_sorting(): void
    {
        $produk = Produk::where('slug', 'pouch-anyaman-mini')->first();
        $produk->varians()->update(['stok' => 0]);

        $this->get('/shop')->assertSee('Pouch Anyaman Mini');
        $this->get('/shop?stok=1')->assertDontSee('Pouch Anyaman Mini');

        $asc = $this->get('/shop?sort=price_asc&stok=1')->viewData('produks')->pluck('harga')->map(fn ($h) => (float) $h)->all();
        $desc = $this->get('/shop?sort=price_desc')->viewData('produks')->pluck('harga')->map(fn ($h) => (float) $h)->all();

        $sorted = $asc;
        sort($sorted);
        $this->assertSame($sorted, $asc);

        $sortedDesc = $desc;
        rsort($sortedDesc);
        $this->assertSame($sortedDesc, $desc);
    }

    public function test_invalid_shop_params_are_rejected(): void
    {
        $this->get('/shop?sort=drop-table')->assertSessionHasErrors('sort');
    }

    public function test_product_page_shows_variants_and_sku(): void
    {
        $varian = VarianProduk::whereHas('produk', fn ($q) => $q->where('slug', 'blouse-linen-oversize'))->first();

        $this->get('/products/blouse-linen-oversize')
            ->assertOk()
            ->assertSee('Blouse Linen Oversize')
            ->assertSee($varian->sku)
            ->assertSee('Ask on WhatsApp');
    }

    public function test_inactive_product_and_inactive_category_return_404(): void
    {
        $this->get('/products/tunik-rayon-harian')->assertNotFound();

        Kategori::where('slug', 'tas-aksesoris')->update(['status' => 'nonaktif']);
        $this->get('/products/tote-bag-kanvas')->assertNotFound();
        $this->get('/shop')->assertDontSee('Tote Bag Kanvas');
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->get('/products/tidak-ada')->assertNotFound();
    }

    public function test_bag_shows_only_the_owners_items(): void
    {
        $this->get('/bag')->assertSee('Your bag is empty');

        $varian = VarianProduk::with('produk')->first();

        // keranjang milik sesi lain tidak boleh tampil
        Cart::create([
            'session_id' => 'other', 'owner_key' => Cart::keyForSession('other'),
            'varian_produk_id' => $varian->id, 'qty' => 2,
        ]);
        $this->get('/bag')->assertSee('Your bag is empty');

        // keranjang milik user yang login tampil lengkap dengan SKU
        $user = \App\Models\User::where('email', config('demo.user_email'))->first();
        Cart::create([
            'user_id' => $user->id, 'owner_key' => Cart::keyForUser($user->id),
            'varian_produk_id' => $varian->id, 'qty' => 2,
        ]);

        $this->actingAs($user)->get('/bag')
            ->assertSee($varian->produk->nama_produk)
            ->assertSee($varian->sku)
            ->assertDontSee('Your bag is empty');
    }

    public function test_faq_is_grouped_and_gallery_uses_local_images(): void
    {
        $this->get('/faq')->assertSee('Pengiriman')->assertSee('Bagaimana cara memesan?');
        $this->get('/gallery')->assertSee('images/placeholders/gallery-1.svg', false);
    }
}
