<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_overview_uses_the_shared_account_navigation(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My account')
            ->assertSee('My orders')
            ->assertSee('Profile & addresses');
    }

    public function test_customer_can_view_orders_and_delivery_progress(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, [
            'payment_status' => Order::PAYMENT_PAID,
            'status' => Order::STATUS_SHIPPED,
            'kurir' => 'JNE',
            'layanan_kurir' => 'Regular',
            'nomor_resi' => 'AWB-12345',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'nama_produk' => 'Arc table lamp',
            'sku' => 'LAMP-001',
            'qty' => 1,
            'harga' => 125000,
            'subtotal' => 125000,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Confirmed')
            ->assertSee('Preparing')
            ->assertSee('In Transit')
            ->assertSee('Delivered')
            ->assertSee('View order');

        StoreSetting::current()->update(['whatsapp_number' => '08123456789']);
        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('AWB-12345')
            ->assertSee('JNE')
            ->assertSee('Regular')
            ->assertSee('Arc table lamp')
            ->assertSee('Help with this order on WhatsApp')
            ->assertSee('wa.me/628123456789');
    }

    public function test_customer_cannot_view_another_users_order(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $order = $this->createOrder($owner);

        $this->actingAs($otherUser)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }

    public function test_unpaid_order_shows_payment_message_instead_of_tracking_steps(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Tracking will start after payment is confirmed.')
            ->assertSee('Awaiting payment');
    }

    private function createOrder(User $customer, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $customer->id,
            'order_code' => 'ORD-'.Str::upper(Str::random(10)),
            'nama_pembeli' => $customer->name,
            'email' => $customer->email,
            'phone' => '08123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'provinsi' => 'Jawa Tengah',
            'kota' => 'Semarang',
            'kode_pos' => '50131',
            'subtotal' => 125000,
            'ongkir' => 10000,
            'total' => 135000,
            'payment_status' => Order::PAYMENT_PENDING,
            'status' => Order::STATUS_PENDING,
        ], $overrides));
    }
}
