<?php

namespace App\Http\Controllers;

use App\Exceptions\CartException;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;

class CartItemController extends Controller
{
    public function store(StoreCartItemRequest $request, CartService $cart): RedirectResponse
    {
        try {
            $cart->add((int) $request->validated('varian_produk_id'), (int) ($request->validated('qty') ?? 1));
        } catch (CartException $e) {
            return back()->with('cart_error', $e->getMessage());
        }

        return back()->with('cart_success', 'Ditambahkan ke tas.');
    }

    public function update(UpdateCartItemRequest $request, Cart $cart, CartService $service): RedirectResponse
    {
        try {
            $service->update($cart, (int) $request->validated('qty'));
        } catch (CartException $e) {
            return back()->with('cart_error', $e->getMessage());
        }

        return back();
    }

    public function destroy(Cart $cart, CartService $service): RedirectResponse
    {
        $service->remove($cart);

        return back()->with('cart_success', 'Item dihapus dari tas.');
    }
}
