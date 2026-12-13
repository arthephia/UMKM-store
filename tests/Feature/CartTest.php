<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Produk;
use App\Models\User;
use App\Models\VarianProduk;
use App\Services\CartService;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Catatan: klien tes Laravel tidak membawa cookie sesi antar-request, sehingga alur guest lintas request
 * diuji pada level service (ID sesi eksplisit); alur HTTP memakai pengguna login (owner_key stabil).
 */
class CartTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['demo.admin_password' => 'admin-pass-123', 'demo.user_password' => 'user-pass-123']);
        $this->seed();
        $this->user = User::where('email', config('demo.user_email'))->first();
    }

    private function varian(int $stok = 10, string $slug = 'blouse-linen-oversize'): VarianProduk
    {
        $varian = Produk::where('slug', $slug)->first()->varians()->orderBy('id')->first();
        $varian->update(['stok' => $stok]);

        return $varian->fresh();
    }

    private function add(VarianProduk $varian, int $qty = 1, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->user)
            ->post(route('bag.items.store'), ['varian_produk_id' => $varian->id, 'qty' => $qty]);
    }

    public function test_guest_add_creates_session_owned_row(): void
    {
        $varian = $this->varian();

        $this->post(route('bag.items.store'), ['varian_produk_id' => $varian->id])
            ->assertSessionHas('cart_success');

        $row = Cart::where('varian_produk_id', $varian->id)->first();
        $this->assertNotNull($row);
        $this->assertNull($row->user_id);
        $this->assertStringStartsWith('session:', $row->owner_key);
    }

    public function test_adding_same_variant_twice_merges_into_one_row(): void
    {
        $varian = $this->varian(10);

        $this->add($varian)->assertSessionHas('cart_success');
        $this->add($varian, 2);

        $this->assertSame(1, Cart::where('owner_key', Cart::keyForUser($this->user->id))->count());
        $this->assertSame(3, Cart::first()->qty);
    }

    public function test_cannot_add_out_of_stock_or_more_than_stock(): void
    {
        $habis = $this->varian(0);
        $this->add($habis)->assertSessionHas('cart_error');
        $this->assertSame(0, Cart::count());

        $tiga = $this->varian(3);
        $this->add($tiga, 4)->assertSessionHas('cart_error', 'Stok tidak mencukupi. Tersisa 3 pcs.');
        $this->assertSame(0, Cart::count());

        // total gabungan juga divalidasi (2 + 2 > 3)
        $this->add($tiga, 2)->assertSessionHas('cart_success');
        $this->add($tiga, 2)->assertSessionHas('cart_error');
        $this->assertSame(2, Cart::first()->qty);
    }

    public function test_variant_is_required_and_must_exist(): void
    {
        $this->actingAs($this->user)->post(route('bag.items.store'), [])->assertSessionHasErrors('varian_produk_id');
        $this->actingAs($this->user)->post(route('bag.items.store'), ['varian_produk_id' => 999999])->assertSessionHasErrors('varian_produk_id');
        $this->assertSame(0, Cart::count());
    }

    public function test_variant_of_inactive_product_cannot_be_added(): void
    {
        $varian = $this->varian(10, 'tunik-rayon-harian'); // produk nonaktif

        $this->add($varian)->assertSessionHas('cart_error');
        $this->assertSame(0, Cart::count());
    }

    public function test_update_quantity_is_validated_against_latest_stock(): void
    {
        $varian = $this->varian(5);
        $this->add($varian, 2);
        $row = Cart::first();

        $this->actingAs($this->user)->patch(route('bag.items.update', $row), ['qty' => 4])->assertSessionDoesntHaveErrors();
        $this->assertSame(4, $row->fresh()->qty);

        // stok turun di database, lalu pelanggan mencoba menaikkan jumlah
        $varian->update(['stok' => 4]);
        $this->actingAs($this->user)->patch(route('bag.items.update', $row), ['qty' => 5])->assertSessionHas('cart_error');
        $this->assertSame(4, $row->fresh()->qty);

        $this->actingAs($this->user)->patch(route('bag.items.update', $row), ['qty' => 0]);
        $this->assertModelMissing($row);
    }

    public function test_remove_item(): void
    {
        $this->add($this->varian());
        $row = Cart::first();

        $this->actingAs($this->user)->delete(route('bag.items.destroy', $row))->assertSessionHas('cart_success');
        $this->assertModelMissing($row);
    }

    public function test_other_owners_rows_cannot_be_changed(): void
    {
        $varian = $this->varian();
        $row = Cart::create([
            'session_id' => 'orang-lain', 'owner_key' => Cart::keyForSession('orang-lain'),
            'varian_produk_id' => $varian->id, 'qty' => 1,
        ]);

        $this->actingAs($this->user)->patch(route('bag.items.update', $row), ['qty' => 3])->assertNotFound();
        $this->actingAs($this->user)->delete(route('bag.items.destroy', $row))->assertNotFound();
        $this->assertSame(1, $row->fresh()->qty);
    }

    public function test_bag_page_shows_items_and_header_count(): void
    {
        $varian = $this->varian();
        $this->add($varian, 2);

        $this->actingAs($this->user)->get('/bag')
            ->assertOk()
            ->assertSee('Blouse Linen Oversize')
            ->assertSee($varian->sku)
            ->assertSee('Bag, 2 item', false);
    }

    public function test_merge_combines_same_variant_and_clears_guest_cart(): void
    {
        $a = $this->varian(10);
        $b = Produk::where('slug', 'kemeja-katun-basic')->first()->varians()->first();
        $b->update(['stok' => 10]);

        Cart::create(['user_id' => $this->user->id, 'owner_key' => Cart::keyForUser($this->user->id), 'varian_produk_id' => $a->id, 'qty' => 1]);
        Cart::create(['session_id' => 'guest-1', 'owner_key' => Cart::keyForSession('guest-1'), 'varian_produk_id' => $a->id, 'qty' => 2]);
        Cart::create(['session_id' => 'guest-1', 'owner_key' => Cart::keyForSession('guest-1'), 'varian_produk_id' => $b->id, 'qty' => 1]);

        app(CartService::class)->mergeGuestCart('guest-1', $this->user);

        $this->assertSame(0, Cart::where('owner_key', Cart::keyForSession('guest-1'))->count());
        $mine = Cart::where('owner_key', Cart::keyForUser($this->user->id))->pluck('qty', 'varian_produk_id');
        $this->assertCount(2, $mine);
        $this->assertSame(3, $mine[$a->id]);
        $this->assertSame(1, $mine[$b->id]);
    }

    public function test_merge_revalidates_stock_and_drops_unavailable_items(): void
    {
        $a = $this->varian(2);                                    // stok kecil
        $habis = $this->varian(10, 'tunik-rayon-harian');         // produk nonaktif
        $c = Produk::where('slug', 'tote-bag-kanvas')->first()->varians()->first();
        $c->update(['stok' => 0]);                                // habis

        foreach ([[$a, 5], [$habis, 1], [$c, 1]] as [$v, $qty]) {
            Cart::create(['session_id' => 'g2', 'owner_key' => Cart::keyForSession('g2'), 'varian_produk_id' => $v->id, 'qty' => $qty]);
        }

        app(CartService::class)->mergeGuestCart('g2', $this->user);

        $rows = Cart::where('owner_key', Cart::keyForUser($this->user->id))->get();
        $this->assertCount(1, $rows);
        $this->assertSame($a->id, $rows->first()->varian_produk_id);
        $this->assertSame(2, $rows->first()->qty); // dibatasi stok
        $this->assertSame(0, Cart::where('owner_key', Cart::keyForSession('g2'))->count());
    }

    public function test_login_event_merges_the_cart_from_the_guest_session(): void
    {
        $varian = $this->varian(10);
        $guestSession = str_repeat('a', 40);

        Cart::create(['session_id' => $guestSession, 'owner_key' => Cart::keyForSession($guestSession), 'varian_produk_id' => $varian->id, 'qty' => 2]);

        session()->setId($guestSession);
        event(new Attempting('web', [], false)); // direkam sebelum sesi dimigrasi saat login
        Auth::guard('web')->login($this->user);  // memicu migrate sesi lalu event Login

        $this->assertSame(0, Cart::where('owner_key', Cart::keyForSession($guestSession))->count());
        $this->assertSame(2, Cart::where('owner_key', Cart::keyForUser($this->user->id))->value('qty'));
    }

    public function test_quick_view_and_add_to_bag_are_rendered(): void
    {
        $this->get('/shop')->assertSee('Quick View')->assertSee('quick-view', false);

        $this->get('/products/blouse-linen-oversize')
            ->assertSee('Add to bag')
            ->assertSee('https://wa.me/6281234567890?text=', false);
    }
}
