<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;

class MidtransService
{
    public function createSnap(Order $order): array
    {
        $this->configure();
        $order->loadMissing('items');

        $itemDetails = $order->items->map(fn ($item) => [
            'id' => (string) ($item->sku ?: $item->id),
            'price' => (int) round((float) $item->harga),
            'quantity' => $item->qty,
            'name' => Str::limit($item->nama_produk, 50, ''),
        ])->all();

        if ((int) $order->ongkir > 0) {
            $itemDetails[] = [
                'id' => 'shipping',
                'price' => (int) round((float) $order->ongkir),
                'quantity' => 1,
                'name' => Str::limit('Shipping - '.$order->kurir, 50, ''),
            ];
        }

        $response = Snap::createTransaction([
            'transaction_details' => [
                'order_id' => $order->midtrans_order_id,
                'gross_amount' => (int) round((float) $order->total),
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $order->nama_pembeli,
                'email' => $order->email,
                'phone' => $order->phone,
                'shipping_address' => [
                    'first_name' => $order->nama_penerima ?: $order->nama_pembeli,
                    'phone' => $order->phone_penerima ?: $order->phone,
                    'address' => $order->alamat,
                    'city' => $order->kota,
                    'postal_code' => $order->kode_pos,
                ],
            ],
            'callbacks' => [
                'finish' => route('checkout.confirmation', $order),
            ],
        ]);

        $token = $response->token ?? null;
        $redirectUrl = $response->redirect_url ?? null;
        $host = is_string($redirectUrl) ? parse_url($redirectUrl, PHP_URL_HOST) : null;

        if (! is_string($token) || $token === ''
            || ! is_string($redirectUrl)
            || ! in_array($host, ['app.sandbox.midtrans.com', 'app.midtrans.com'], true)) {
            throw new RuntimeException('Midtrans did not return a valid Snap token and redirect URL.');
        }

        return ['token' => $token, 'redirect_url' => $redirectUrl];
    }

    public function hasValidSignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $serverKey = $this->serverKey();
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, strtolower($signature));
    }

    private function configure(): void
    {
        Config::$serverKey = $this->serverKey();
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    private function serverKey(): string
    {
        $serverKey = config('services.midtrans.server_key');

        if (! is_string($serverKey) || trim($serverKey) === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY is not configured.');
        }

        return $serverKey;
    }
}
