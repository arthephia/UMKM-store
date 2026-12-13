<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'salesToday' => Order::query()->where('payment_status', Order::PAYMENT_PAID)
                ->whereDate('created_at', today())->sum('total'),
            'salesAllTime' => Order::query()->where('payment_status', Order::PAYMENT_PAID)->sum('total'),
            'ordersToday' => Order::query()->whereDate('created_at', today())->count(),
            'pendingOrders' => Order::query()->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PROCESSING])->count(),
            'activeProducts' => Produk::query()->where('status', 'aktif')->count(),
            'lowStock' => VarianProduk::query()->whereColumn('stok', '<=', 'alert_at')->count(),
            'recentOrders' => Order::query()->latest('id')->limit(8)->get(),
            'lowStockVariants' => VarianProduk::query()->with('produk')->whereColumn('stok', '<=', 'alert_at')
                ->orderBy('stok')->limit(6)->get(),
        ]);
    }
}
