<?php

namespace Tests\Feature;

use App\Mail\OrderPaymentStatusMail;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk;
use App\Models\User;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private VarianProduk $variant;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.is_production' => false,
        ]);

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

    public function test_valid_settlement_marks_order_paid_and_records_transaction_details(): void
    {
        Mail::fake();
        $order = $this->createOrder();
        $payload = $this->signedNotification($order, [
            'transaction_status' => 'settlement',
            'transaction_id' => 'TXN-SETTLED',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'transaction_time' => '2026-12-05 10:00:00',
            'settlement_time' => '2026-12-05 10:01:00',
        ]);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame('TXN-SETTLED', $order->transaction_id);
        $this->assertSame('bank_transfer', $order->payment_type);
        $this->assertSame('accept', $order->fraud_status);
        $this->assertNotNull($order->transaction_time);
        $this->assertNotNull($order->settlement_time);
        $this->assertSame(0, BarangMasuk::count());
        Mail::assertQueued(
            OrderPaymentStatusMail::class,
            fn (OrderPaymentStatusMail $mail) => $mail->order->is($order)
                && str_contains($mail->render(), 'Payment confirmed')
        );
        Mail::assertQueued(OrderPaymentStatusMail::class, 1);
    }

    public function test_accepted_capture_marks_order_paid(): void
    {
        $order = $this->createOrder();
        $payload = $this->signedNotification($order, [
            'transaction_status' => 'capture',
            'transaction_id' => 'TXN-CAPTURED',
            'fraud_status' => 'accept',
        ]);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame('TXN-CAPTURED', $order->fresh()->transaction_id);
    }

    public function test_invalid_signature_and_amount_are_rejected_without_state_changes(): void
    {
        $order = $this->createOrder();
        $invalidSignature = $this->signedNotification($order);
        $invalidSignature['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('midtrans.notifications'), $invalidSignature)->assertForbidden();
        $this->assertSame(Order::PAYMENT_PENDING, $order->fresh()->payment_status);

        $wrongAmount = $this->signedNotification($order, ['gross_amount' => '120000.00']);
        $this->postJson(route('midtrans.notifications'), $wrongAmount)->assertStatus(422);
        $this->assertSame(Order::PAYMENT_PENDING, $order->fresh()->payment_status);
        $this->assertSame(0, BarangMasuk::count());
    }

    public function test_denied_payment_restores_stock_once(): void
    {
        $this->assertFailureRestoresStockOnce('deny');
    }

    public function test_expired_payment_restores_stock_once(): void
    {
        $this->assertFailureRestoresStockOnce('expire');
    }

    public function test_cancelled_payment_restores_stock_once(): void
    {
        $this->assertFailureRestoresStockOnce('cancel');
    }

    public function test_late_success_does_not_reactivate_cancelled_order_or_restore_stock_again(): void
    {
        $this->variant->update(['stok' => 0]);
        $order = $this->createOrder();
        OrderItem::create([
            'order_id' => $order->id,
            'varian_produk_id' => $this->variant->id,
            'nama_produk' => 'Arc table lamp',
            'sku' => $this->variant->sku,
            'qty' => 2,
            'harga' => 100000,
            'subtotal' => 200000,
        ]);

        $this->postJson(route('midtrans.notifications'), $this->signedNotification($order, [
            'transaction_status' => 'expire',
        ]))->assertOk();
        $this->postJson(route('midtrans.notifications'), $this->signedNotification($order, [
            'transaction_status' => 'settlement',
            'transaction_id' => 'TXN-LATE',
        ]))->assertOk();

        $this->assertSame(Order::PAYMENT_FAILED, $order->fresh()->payment_status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(2, $this->variant->fresh()->stok);
        $this->assertSame(1, BarangMasuk::where('order_id', $order->id)->count());
    }

    private function createOrder(): Order
    {
        $orderCode = 'ORD-'.Str::upper(Str::random(12));

        return Order::create([
            'order_code' => $orderCode,
            'midtrans_order_id' => $orderCode,
            'nama_pembeli' => 'Buyer',
            'email' => 'buyer@example.test',
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'subtotal' => 100000,
            'ongkir' => 10000,
            'total' => 110000,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
        ]);
    }

    private function signedNotification(Order $order, array $overrides = []): array
    {
        $notification = array_merge([
            'order_id' => $order->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => '110000.00',
            'transaction_status' => 'pending',
        ], $overrides);
        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].config('services.midtrans.server_key')
        );

        return $notification;
    }

    private function assertFailureRestoresStockOnce(string $status): void
    {
        Mail::fake();
        $order = $this->createOrder();
        OrderItem::create([
            'order_id' => $order->id,
            'varian_produk_id' => $this->variant->id,
            'nama_produk' => 'Arc table lamp',
            'sku' => $this->variant->sku,
            'qty' => 2,
            'harga' => 100000,
            'subtotal' => 200000,
        ]);
        $payload = $this->signedNotification($order, [
            'transaction_status' => $status,
            'transaction_id' => 'TXN-'.$status,
        ]);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame(Order::PAYMENT_FAILED, $order->fresh()->payment_status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->stock_restored_at);
        $this->assertSame(2, $this->variant->fresh()->stok);
        $this->assertSame(1, BarangMasuk::where('order_id', $order->id)->count());
        Mail::assertQueued(OrderPaymentStatusMail::class, fn (OrderPaymentStatusMail $mail) => $mail->order->is($order));
        Mail::assertQueued(OrderPaymentStatusMail::class, 1);
    }
}
