<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->withCount('items')->with('items')->latest('id')->paginate(10),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order); // hanya pemilik pesanan

        return view('orders.show', ['order' => $order->load('items')]);
    }
}
