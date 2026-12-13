<?php

namespace App\Http\Controllers;

use App\Services\ShippingCalculator;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class BagController extends Controller
{
    public function index(Request $request, CartService $cart, ShippingCalculator $shipping): View
    {
        $items = $cart->items();
        $weightGrams = (int) $items->sum(fn ($item) => $item->qty * $item->varian->produk->berat);
        $province = trim((string) $request->query('province', ''));
        $estimates = $shipping->quotesForProvince($province, $weightGrams);

        return view('bag.index', [
            'items' => $items,
            'subtotal' => $cart->subtotal(),
            'weightGrams' => $weightGrams,
            'shippingProvinces' => $shipping->provinces(),
            'shippingProvince' => $province,
            'shippingEstimate' => $estimates->sortBy('amount')->first(),
        ]);
    }
}
