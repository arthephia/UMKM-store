<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Cart;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\Produk;
use App\Models\ShippingRate;
use App\Models\User;
use App\Models\VarianProduk;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Produk $product;

    private VarianProduk $variant;

    private ShippingRate $localRate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->customer = User::factory()->create();
        $category = Kategori::create([
            'nama_kategori' => 'Lighting',
            'slug' => 'lighting',
            'status' => 'aktif',
        ]);
        $this->product = Produk::create([
            'kategori_id' => $category->id,
            'nama_produk' => 'Arc table lamp',
            'slug' => 'arc-table-lamp',
            'harga' => 100000,
            'berat' => 1200,
            'status' => 'aktif',
        ]);
        $this->variant = $this->product->varians()->create([
            'ukuran' => 'Standard',
            'warna' => 'Black',
            'sku' => 'LAMP-001',
            'stok' => 5,
        ]);
        $this->localRate = ShippingRate::create([
            'provinsi' => 'Jawa Tengah',
            'kurir' => 'Kurir Toko',
            'layanan' => 'Regular',
            'tarif_per_kg' => 8000,
            'tarif_minimum' => 5000,
            'estimasi' => '1-2 days',
            'is_active' => true,
        ]);
    }

    public function test_checkout_requires_authentication_and_verified_email(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));

        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)->get(route('checkout.index'))->assertRedirect(route('verification.notice'));
    }

    public function test_bag_estimate_uses_weight_and_region_specific_shipping_rates(): void
    {
        $this->addToBag(2);

        $this->actingAs($this->customer)
            ->get(route('bag.index', ['province' => 'Jawa Tengah']))
            ->assertOk()
            ->assertSee('Estimated shipping')
            ->assertSee('Rp 24.000')
            ->assertSee('Kurir Toko');
    }

    public function test_checkout_reprices_items_reserves_stock_and_creates_snap_order(): void
    {
        Mail::fake();
        $address = $this->savedAddress();
        $this->addToBag(2);
        $this->product->update(['harga' => 120000]);
        $this->mockSnapResponse();

        $payload = [
            'nama_pembeli' => 'Current Buyer',
            'email' => $this->customer->email,
            'phone' => '08123456789',
            'address_id' => $address->id,
            'shipping_rate_id' => $this->localRate->id,
        ];
        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $payload)
            ->assertRedirect(route('checkout.confirmation', Order::query()->first()));

        $order = Order::query()->firstOrFail();
        $this->assertSame(Order::PAYMENT_PENDING, $order->payment_status);
        $this->assertSame($order->order_code, $order->midtrans_order_id);
        $this->assertSame('120000.00', $order->items()->firstOrFail()->harga);
        $this->assertSame(240000.0, (float) $order->subtotal);
        $this->assertSame(24000.0, (float) $order->ongkir);
        $this->assertSame(264000.0, (float) $order->total);
        $this->assertSame('snap-test-token', $order->snap_token);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v1/transactions/test', $order->snap_redirect_url);
        $this->assertSame(3, $this->variant->fresh()->stok);
        $this->assertSame(0, Cart::count());
        $this->assertDatabaseHas('barang_keluars', [
            'varian_produk_id' => $this->variant->id,
            'jumlah' => 2,
            'sumber' => 'order',
            'order_id' => $order->id,
        ]);
        Mail::assertQueued(
            OrderConfirmationMail::class,
            fn (OrderConfirmationMail $mail) => $mail->order->is($order)
                && str_contains($mail->render(), $order->order_code)
        );

        $this->post(route('checkout.store'), $payload)->assertSessionHasErrors('items');
        $this->assertSame(1, Order::count());
        $this->assertSame(3, $this->variant->fresh()->stok);
        $this->assertDatabaseCount('barang_keluars', 1);
        Mail::assertQueued(OrderConfirmationMail::class, 1);
    }

    public function test_checkout_can_save_a_new_default_address(): void
    {
        $this->addToBag();
        $this->mockSnapResponse();

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), [
                'nama_pembeli' => 'New Buyer',
                'email' => $this->customer->email,
                'phone' => '08123456789',
                'nama_penerima' => 'New Recipient',
                'phone_penerima' => '08123456789',
                'alamat' => 'Jl. Merdeka No. 1',
                'provinsi' => 'Jawa Tengah',
                'kota' => 'Semarang',
                'kode_pos' => '50131',
                'label' => 'Studio',
                'save_address' => 1,
                'is_default' => 1,
                'shipping_rate_id' => $this->localRate->id,
            ])
            ->assertRedirect(route('checkout.confirmation', Order::query()->first()));

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $this->customer->id,
            'label' => 'Studio',
            'nama_penerima' => 'New Recipient',
            'is_default' => true,
        ]);
    }

    public function test_checkout_rejects_stale_stock_and_shipping_for_another_region(): void
    {
        $this->addToBag(2);
        $this->variant->update(['stok' => 1]);
        $gateway = Mockery::mock(MidtransService::class);
        $gateway->shouldNotReceive('createSnap');
        $this->app->instance(MidtransService::class, $gateway);

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $this->savedAddressPayload() + [
                'shipping_rate_id' => $this->localRate->id,
            ])
            ->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());

        $this->variant->update(['stok' => 5]);
        Cart::query()->delete();
        $address = $this->savedAddress();
        $this->addToBag();
        $nationwideRate = ShippingRate::create([
            'provinsi' => '*',
            'kurir' => 'JNE',
            'layanan' => 'REG',
            'tarif_per_kg' => 10000,
            'tarif_minimum' => 10000,
            'is_active' => true,
        ]);
        $this->actingAs($this->customer)
            ->post(route('checkout.store'), [
                'nama_pembeli' => 'Buyer',
                'email' => $this->customer->email,
                'phone' => '08123456789',
                'address_id' => $address->id,
                'shipping_rate_id' => $nationwideRate->id,
            ])
            ->assertSessionHasErrors('shipping_rate_id');

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $this->variant->fresh()->stok);
    }

    public function test_snap_failure_rolls_back_order_stock_and_cart_changes(): void
    {
        Mail::fake();
        $this->addToBag(2);
        $gateway = Mockery::mock(MidtransService::class);
        $gateway->shouldReceive('createSnap')->once()->andThrow(new RuntimeException('Midtrans unavailable.'));
        $this->app->instance(MidtransService::class, $gateway);

        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $this->savedAddressPayload() + [
                'shipping_rate_id' => $this->localRate->id,
            ])
            ->assertServerError();

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $this->variant->fresh()->stok);
        $this->assertSame(1, Cart::count());
        $this->assertDatabaseCount('barang_keluars', 0);
        Mail::assertQueued(OrderConfirmationMail::class, 0);
    }

    private function addToBag(int $qty = 1): void
    {
        Cart::create([
            'user_id' => $this->customer->id,
            'owner_key' => Cart::keyForUser($this->customer->id),
            'varian_produk_id' => $this->variant->id,
            'qty' => $qty,
        ]);
    }

    private function savedAddress()
    {
        return $this->customer->addresses()->create([
            'label' => 'Home',
            'nama_penerima' => 'Saved Recipient',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'is_default' => true,
        ]);
    }

    private function savedAddressPayload(): array
    {
        $address = $this->savedAddress();

        return [
            'nama_pembeli' => 'Buyer',
            'email' => $this->customer->email,
            'phone' => '08123456789',
            'address_id' => $address->id,
        ];
    }

    private function mockSnapResponse(): void
    {
        $gateway = Mockery::mock(MidtransService::class);
        $gateway->shouldReceive('createSnap')->once()->andReturn([
            'token' => 'snap-test-token',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions/test',
        ]);
        $this->app->instance(MidtransService::class, $gateway);
    }
}
