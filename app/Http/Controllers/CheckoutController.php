<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Mail\OrderConfirmationMail;
use App\Models\BarangKeluar;
use App\Models\Cart;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\Produk;
use App\Models\ShippingRate;
use App\Models\VarianProduk;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\ShippingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart, ShippingCalculator $shipping): View|RedirectResponse
    {
        $items = $cart->items();
        if ($items->isEmpty()) {
            return to_route('bag.index')->with('cart_error', 'Your bag is empty.');
        }

        $addresses = $request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get();
        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $weightGrams = (int) $items->sum(fn ($item) => $item->qty * $item->varian->produk->berat);
        $shippingQuotes = $defaultAddress
            ? $shipping->quotesForProvince($defaultAddress->provinsi, $weightGrams)
            : collect();

        return view('checkout.index', [
            'items' => $items,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'weightGrams' => $weightGrams,
            'shippingRates' => $shipping->ratesWithAmounts($weightGrams),
            'initialRateId' => old('shipping_rate_id', $shippingQuotes->first()['id'] ?? ''),
            'subtotal' => $items->sum(fn ($item) => $item->qty * (int) round((float) $item->varian->produk->harga)),
        ]);
    }

    public function store(
        CheckoutRequest $request,
        ShippingCalculator $shipping,
        MidtransService $midtrans
    ): RedirectResponse {
        $data = $request->validated();
        $user = $request->user();

        $order = DB::transaction(function () use ($data, $user, $shipping, $midtrans) {
            $cartItems = Cart::query()
                ->where('owner_key', Cart::keyForUser($user->id))
                ->orderBy('varian_produk_id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Your bag is empty.']);
            }

            $lines = [];
            $subtotal = 0;
            $weightGrams = 0;

            foreach ($cartItems as $cartItem) {
                $variant = VarianProduk::query()->lockForUpdate()->find($cartItem->varian_produk_id);
                if (! $variant) {
                    throw ValidationException::withMessages(['items' => 'An item in your bag is no longer available.']);
                }

                $product = Produk::withTrashed()->lockForUpdate()->find($variant->produk_id);
                $category = $product
                    ? Kategori::query()->lockForUpdate()->find($product->kategori_id)
                    : null;

                if (! $product || $product->trashed() || $product->status !== 'aktif' || $category?->status !== 'aktif') {
                    throw ValidationException::withMessages(['items' => 'An item in your bag is no longer available.']);
                }

                if ($cartItem->qty < 1 || $cartItem->qty > CartService::MAX_QTY || $cartItem->qty > $variant->stok) {
                    throw ValidationException::withMessages([
                        'items' => "Stock changed for {$product->nama_produk}. Please update your bag and try again.",
                    ]);
                }

                $unitPrice = (int) round((float) $product->harga);
                $lineSubtotal = $unitPrice * $cartItem->qty;
                $subtotal += $lineSubtotal;
                $weightGrams += (int) $product->berat * $cartItem->qty;
                $lines[] = [
                    'variant' => $variant,
                    'qty' => $cartItem->qty,
                    'nama_produk' => $product->nama_produk,
                    'sku' => $variant->sku,
                    'ukuran' => $variant->ukuran,
                    'warna' => $variant->warna,
                    'gambar' => $product->gambar_utama,
                    'harga' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            if (filled($data['address_id'] ?? null)) {
                $address = $user->addresses()->lockForUpdate()->find($data['address_id']);
                if (! $address) {
                    throw ValidationException::withMessages(['address_id' => 'Choose one of your saved addresses.']);
                }
                $delivery = [
                    'nama_penerima' => $address->nama_penerima,
                    'phone_penerima' => $address->phone,
                    'alamat' => $address->alamat,
                    'provinsi' => $address->provinsi,
                    'kota' => $address->kota,
                    'kode_pos' => $address->kode_pos,
                ];
            } else {
                $delivery = [
                    'nama_penerima' => $data['nama_penerima'],
                    'phone_penerima' => $data['phone_penerima'],
                    'alamat' => $data['alamat'],
                    'provinsi' => trim($data['provinsi']),
                    'kota' => $data['kota'],
                    'kode_pos' => $data['kode_pos'],
                ];
            }

            $shippingRate = ShippingRate::query()
                ->whereKey($data['shipping_rate_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $shippingRate || ! $shipping->isAvailableForProvince($shippingRate, $delivery['provinsi'])) {
                throw ValidationException::withMessages([
                    'shipping_rate_id' => 'That shipping option is no longer available for the selected province.',
                ]);
            }

            $shippingAmount = $shipping->amount($shippingRate, $weightGrams);
            $orderCode = 'ORD-'.Str::upper((string) Str::ulid());

            $order = Order::create([
                'user_id' => $user->id,
                'order_code' => $orderCode,
                'midtrans_order_id' => $orderCode,
                'nama_pembeli' => $data['nama_pembeli'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                ...$delivery,
                'catatan' => $data['catatan'] ?? null,
                'kurir' => $shippingRate->kurir,
                'layanan_kurir' => $shippingRate->layanan,
                'berat_total' => $weightGrams,
                'subtotal' => $subtotal,
                'ongkir' => $shippingAmount,
                'total' => $subtotal + $shippingAmount,
                'payment_status' => Order::PAYMENT_PENDING,
                'status' => Order::STATUS_PENDING,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'varian_produk_id' => $line['variant']->id,
                    'nama_produk' => $line['nama_produk'],
                    'sku' => $line['sku'],
                    'ukuran' => $line['ukuran'],
                    'warna' => $line['warna'],
                    'gambar' => $line['gambar'],
                    'qty' => $line['qty'],
                    'harga' => $line['harga'],
                    'subtotal' => $line['subtotal'],
                ]);

                $line['variant']->decrement('stok', $line['qty']);
                BarangKeluar::create([
                    'varian_produk_id' => $line['variant']->id,
                    'user_id' => $user->id,
                    'jumlah' => $line['qty'],
                    'tanggal' => today(),
                    'catatan' => 'Stok dicadangkan untuk pesanan '.$order->order_code,
                    'sumber' => 'order',
                    'order_id' => $order->id,
                ]);
            }

            if (empty($data['address_id']) && ($data['save_address'] ?? false)) {
                $makeDefault = (bool) ($data['is_default'] ?? false) || ! $user->addresses()->exists();
                if ($makeDefault) {
                    $user->addresses()->update(['is_default' => false]);
                }
                $user->addresses()->create([
                    'label' => ($data['label'] ?? null) ?: 'Home',
                    'nama_penerima' => $delivery['nama_penerima'],
                    'phone' => $delivery['phone_penerima'],
                    'alamat' => $delivery['alamat'],
                    'provinsi' => $delivery['provinsi'],
                    'kota' => $delivery['kota'],
                    'kode_pos' => $delivery['kode_pos'],
                    'is_default' => $makeDefault,
                ]);
            }

            Cart::query()->whereKey($cartItems->modelKeys())->delete();

            $snap = $midtrans->createSnap($order->load('items'));
            $order->forceFill([
                'snap_token' => $snap['token'],
                'snap_redirect_url' => $snap['redirect_url'],
            ])->save();
            Mail::to($order->email)->queue((new OrderConfirmationMail($order))->afterCommit());

            return $order;
        });

        return to_route('checkout.confirmation', $order);
    }

    public function confirmation(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('checkout.confirmation', ['order' => $order->load('items')]);
    }
}
