<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class AccountController extends Controller
{
    /** Route name "dashboard" dipertahankan agar redirect bawaan Breeze (login/register/verifikasi) tetap bekerja. */
    public function overview(Request $request)
    {
        $user = $request->user();

        // Admin diarahkan ke dashboard admin begitu rutenya tersedia (Phase 5).
        if ($user->isAdmin() && Route::has('admin.dashboard')) {
            return redirect()->route('admin.dashboard');
        }

        return view('account.overview', [
            'user' => $user,
            'ordersPlaced' => $user->orders()->count(),
            'onItsWay' => $user->orders()->where('payment_status', Order::PAYMENT_PAID)->where('status', Order::STATUS_SHIPPED)->count(),
            'recentOrders' => $user->orders()->latest('id')->limit(5)->get(),
        ]);
    }
}