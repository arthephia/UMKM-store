<?php

namespace Tests\Feature;

use App\Mail\OrderShipmentMail;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['demo.admin_password' => 'admin-pass-123', 'demo.user_password' => 'user-pass-123']);
        $this->seed();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $user;
    }

    public function test_admin_pages_are_protected_and_render_for_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        $this->actingAs($this->admin());
        foreach ([
            '/admin', '/admin/products', '/admin/products/create', '/admin/categories',
            '/admin/orders', '/admin/inventory', '/admin/settings',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_admin_interface_uses_indonesian_for_primary_navigation_and_actions(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('Dasbor')
            ->assertSee('Aksi cepat');

        $this->get('/admin/products')
            ->assertOk()
            ->assertSee('Produk baru')
            ->assertSee('Cari nama atau SKU');

        $this->get('/admin/orders')
            ->assertOk()
            ->assertSee('Semua status')
            ->assertSee('Menunggu')
            ->assertSee('Dibatalkan');
    }

    public function test_admin_can_create_product_with_variants(): void
    {
        $category = Kategori::firstOrFail();
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/products', [
            'kategori_id' => $category->id,
            'nama_produk' => 'Admin-created item',
            'slug' => '',
            'harga' => 125000,
            'berat' => 250,
            'status' => 'aktif',
            'is_featured' => '1',
            'varians' => [
                ['ukuran' => 'M', 'warna' => 'Olive', 'sku' => 'ADMIN-ITEM-M-OLIVE', 'stok' => 4, 'alert_at' => 2],
            ],
        ]);

        $product = Produk::where('nama_produk', 'Admin-created item')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame('admin-created-item', $product->slug);
        $this->assertTrue($product->is_featured);
        $this->assertDatabaseHas('varian_produks', [
            'produk_id' => $product->id,
            'sku' => 'ADMIN-ITEM-M-OLIVE',
            'stok' => 4,
        ]);
    }

    public function test_admin_can_create_and_update_category(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/categories', [
            'nama_kategori' => 'Home objects',
            'slug' => '',
            'status' => 'aktif',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Kategori::where('nama_kategori', 'Home objects')->firstOrFail();
        $this->put(route('admin.categories.update', $category), [
            'nama_kategori' => 'Home objects & decor',
            'slug' => 'home-decor',
            'status' => 'nonaktif',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('kategories', [
            'id' => $category->id,
            'nama_kategori' => 'Home objects & decor',
            'slug' => 'home-decor',
            'status' => 'nonaktif',
        ]);
    }

    public function test_admin_stock_adjustment_is_audited_and_cannot_overdraw(): void
    {
        $admin = $this->admin();
        $variant = VarianProduk::firstOrFail();
        $initialStock = $variant->stok;

        $this->actingAs($admin)->post('/admin/inventory', [
            'variant_id' => $variant->id,
            'direction' => 'in',
            'quantity' => 3,
            'tanggal' => today()->toDateString(),
            'catatan' => 'Restock',
        ])->assertRedirect(route('admin.inventory.index'));

        $this->assertSame($initialStock + 3, $variant->fresh()->stok);
        $this->assertDatabaseHas('barang_masuks', [
            'varian_produk_id' => $variant->id,
            'jumlah' => 3,
            'user_id' => $admin->id,
            'sumber' => 'manual',
        ]);

        $this->from('/admin/inventory')->post('/admin/inventory', [
            'variant_id' => $variant->id,
            'direction' => 'out',
            'quantity' => $variant->fresh()->stok + 1,
            'tanggal' => today()->toDateString(),
        ])->assertSessionHasErrors('quantity');
        $this->assertSame($initialStock + 3, $variant->fresh()->stok);
    }

    public function test_admin_must_pack_all_items_before_shipping_a_paid_order(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $order = Order::create([
            'order_code' => 'ORD-ADMIN-001',
            'nama_pembeli' => 'Customer',
            'email' => 'customer@example.test',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'subtotal' => 100000,
            'ongkir' => 0,
            'total' => 100000,
            'payment_status' => Order::PAYMENT_PAID,
            'status' => Order::STATUS_PROCESSING,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'nama_produk' => 'Lamp',
            'sku' => 'LAMP-001',
            'qty' => 1,
            'harga' => 100000,
            'subtotal' => 100000,
        ]);

        $this->actingAs($admin)->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_SHIPPED])
            ->assertSessionHasErrors('status');
        $this->assertSame(Order::STATUS_PROCESSING, $order->fresh()->status);

        $this->patch(route('admin.orders.packing', [$order, $item]), ['is_packed' => 1])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_SHIPPED,
            'nomor_resi' => 'TRACK-123',
        ])->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);
        $this->assertSame('TRACK-123', $order->fresh()->nomor_resi);
        $this->assertTrue($item->fresh()->is_packed);
        Mail::assertQueued(
            OrderShipmentMail::class,
            fn (OrderShipmentMail $mail) => $mail->order->is($order)
                && str_contains($mail->render(), 'TRACK-123')
        );
        Mail::assertQueued(OrderShipmentMail::class, 1);
    }

    public function test_cancelling_an_order_restores_reserved_stock_once(): void
    {
        $admin = $this->admin();
        $variant = VarianProduk::firstOrFail();
        $reservedQty = 2;
        $variant->decrement('stok', $reservedQty);
        $order = Order::create([
            'order_code' => 'ORD-ADMIN-CANCEL',
            'nama_pembeli' => 'Customer',
            'email' => 'customer@example.test',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'subtotal' => 100000,
            'ongkir' => 0,
            'total' => 100000,
            'status' => Order::STATUS_PENDING,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'varian_produk_id' => $variant->id,
            'nama_produk' => 'Lamp',
            'sku' => $variant->sku,
            'qty' => $reservedQty,
            'harga' => 50000,
            'subtotal' => 100000,
        ]);
        $stockBeforeCancel = $variant->fresh()->stok;

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_CANCELLED,
        ])->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame($stockBeforeCancel + $reservedQty, $variant->fresh()->stok);
        $this->assertNotNull($order->fresh()->stock_restored_at);
        $this->assertDatabaseHas('barang_masuks', [
            'varian_produk_id' => $variant->id,
            'jumlah' => $reservedQty,
            'sumber' => 'order_batal',
            'order_id' => $order->id,
        ]);
    }

    public function test_admin_can_update_storefront_settings(): void
    {
        $this->actingAs($this->admin())->put('/admin/settings', [
            'store_name' => 'Common Home',
            'tagline' => 'Well made things.',
            'theme_preset' => 'custom',
            'typography' => 'inter',
            'bg_color' => '#FAF9F6',
            'surface_color' => '#EAEDE6',
            'ink_color' => '#252A26',
            'accent_color' => '#435747',
            'brand_pillars' => [
                ['title' => 'Thoughtfully selected', 'text' => 'A'],
                ['title' => 'Made for everyday', 'text' => 'B'],
                ['title' => 'A personal touch', 'text' => 'C'],
            ],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('Common Home', StoreSetting::current()->store_name);
        $this->assertSame('Well made things.', StoreSetting::current()->tagline);
    }

    public function test_shop_menu_links_to_home_while_collections_stays_on_catalog(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<a href="'.route('home').'"', false)
            ->assertSee('<a href="'.route('shop.index').'"', false)
            ->assertSee('>Shop</a>', false)
            ->assertSee('>Collections</a>', false)
            ->assertSee(':class="{ \'underline\': true && !search }"', false)
            ->assertSee(':class="{ \'underline\': search }"', false);
    }
}
