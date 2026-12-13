<?php

namespace Tests\Feature;

use App\Mail\OrderPaymentStatusMail;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderExpirationTest extends TestCase
{
    use RefreshDatabase;

    private VarianProduk $variant;

    protected function setUp(): void
    {
        parent::setUp();

        config(['orders.pending_expiration_minutes' => 1440]);
        $category = Kategori::create([
            'nama_kategori' => 'Lighting',
            'slug' => 'lighting',
            'status' => 'aktif',
        ]);
        $product = Produk::create([
            'kategori_id' => $category->id,
            'nama_produk' => 'Arc table lamp',
            'slug' => 'arc-table-lamp',
            'harga' => 100000,
            'berat' => 1200,
            'status' => 'aktif',
        ]);
        $this->variant = $product->varians()->create([
            'ukuran' => 'Standard',
            'warna' => 'Black',
            'sku' => 'LAMP-001',
            'stok' => 0,
        ]);
    }

    public function test_command_cancels_only_expired_pending_orders_and_restores_stock_once(): void
    {
        Mail::fake();
        $expired = $this->createOrder('ORD-EXPIRED-001', Order::PAYMENT_PENDING, now()->subHours(25));
        OrderItem::create([
            'order_id' => $expired->id,
            'varian_produk_id' => $this->variant->id,
            'nama_produk' => 'Arc table lamp',
            'sku' => $this->variant->sku,
            'qty' => 2,
            'harga' => 100000,
            'subtotal' => 200000,
        ]);
        $stillPending = $this->createOrder('ORD-PENDING-001', Order::PAYMENT_PENDING, now());
        $paid = $this->createOrder('ORD-PAID-001', Order::PAYMENT_PAID, now()->subDays(3));

        $this->artisan('orders:expire-pending')
            ->expectsOutput('Expired 1 pending order(s).')
            ->assertSuccessful();

        $this->assertSame(Order::PAYMENT_FAILED, $expired->fresh()->payment_status);
        $this->assertSame(Order::STATUS_CANCELLED, $expired->fresh()->status);
        $this->assertNotNull($expired->fresh()->stock_restored_at);
        $this->assertSame(2, $this->variant->fresh()->stok);
        $this->assertDatabaseHas('barang_masuks', [
            'order_id' => $expired->id,
            'jumlah' => 2,
            'sumber' => 'order_batal',
        ]);
        $this->assertSame(Order::PAYMENT_PENDING, $stillPending->fresh()->payment_status);
        $this->assertSame(Order::PAYMENT_PAID, $paid->fresh()->payment_status);

        $this->artisan('orders:expire-pending')
            ->expectsOutput('Expired 0 pending order(s).')
            ->assertSuccessful();

        $this->assertSame(2, $this->variant->fresh()->stok);
        $this->assertSame(1, BarangMasuk::where('order_id', $expired->id)->count());
        Mail::assertQueued(
            OrderPaymentStatusMail::class,
            fn (OrderPaymentStatusMail $mail) => $mail->order->is($expired)
                && str_contains($mail->render(), 'Payment not completed')
        );
        Mail::assertQueued(OrderPaymentStatusMail::class, 1);
    }

    private function createOrder(string $code, string $paymentStatus, $createdAt): Order
    {
        $order = Order::create([
            'order_code' => $code,
            'nama_pembeli' => 'Buyer',
            'email' => 'buyer@example.test',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'subtotal' => 200000,
            'ongkir' => 10000,
            'total' => 210000,
            'payment_status' => $paymentStatus,
            'status' => Order::STATUS_PENDING,
        ]);
        $order->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $order;
    }
}
