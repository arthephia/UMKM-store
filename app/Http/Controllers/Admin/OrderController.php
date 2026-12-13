<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderShipmentMail;
use App\Models\BarangMasuk;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\VarianProduk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::query()->latest('id');
        if ($request->filled('status') && in_array($request->query('status'), [
            Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED,
            Order::STATUS_COMPLETED, Order::STATUS_CANCELLED,
        ], true)) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($subquery) use ($term) {
                $subquery->where('order_code', 'like', '%'.$term.'%')
                    ->orWhere('nama_pembeli', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%');
            });
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate(20)->withQueryString(),
            'statusFilter' => (string) $request->query('status', ''),
            'search' => (string) $request->query('q', ''),
            'statuses' => [
                Order::STATUS_PENDING => 'Menunggu',
                Order::STATUS_PROCESSING => 'Diproses',
                Order::STATUS_SHIPPED => 'Dikirim',
                Order::STATUS_COMPLETED => 'Selesai',
                Order::STATUS_CANCELLED => 'Dibatalkan',
            ],
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load('items'),
            'statuses' => Order::TRANSITIONS[$order->status] ?? [],
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Order::TRANSITIONS))],
            'nomor_resi' => ['nullable', 'string', 'max:100'],
            'kurir' => ['nullable', 'string', 'max:50'],
            'layanan_kurir' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $previousStatus = $lockedOrder->status;
            $previousTrackingNumber = $lockedOrder->nomor_resi;
            $next = $data['status'] ?? null;
            if ($next) {
                if (! $lockedOrder->canTransitionTo($next)) {
                    throw ValidationException::withMessages(['status' => 'Pesanan tidak dapat diubah ke status yang dipilih.']);
                }
                if (in_array($next, [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED, Order::STATUS_COMPLETED], true)
                    && ! $lockedOrder->isPaid()) {
                    throw ValidationException::withMessages(['status' => 'Hanya pesanan yang sudah dibayar yang dapat diproses atau dikirim.']);
                }
                if ($next === Order::STATUS_SHIPPED && $lockedOrder->items()->where('is_packed', false)->exists()) {
                    throw ValidationException::withMessages(['status' => 'Kemas semua barang sebelum menandai pesanan sebagai dikirim.']);
                }
            }

            $lockedOrder->fill([
                'status' => $next ?? $lockedOrder->status,
                'nomor_resi' => $data['nomor_resi'] ?? $lockedOrder->nomor_resi,
                'kurir' => $data['kurir'] ?? $lockedOrder->kurir,
                'layanan_kurir' => $data['layanan_kurir'] ?? $lockedOrder->layanan_kurir,
            ])->save();

            $trackingChanged = $lockedOrder->nomor_resi !== $previousTrackingNumber;
            $becameShipped = $previousStatus !== Order::STATUS_SHIPPED
                && $lockedOrder->status === Order::STATUS_SHIPPED;
            if ($lockedOrder->isPaid() && filled($lockedOrder->nomor_resi) && ($trackingChanged || $becameShipped)) {
                Mail::to($lockedOrder->email)->queue((new OrderShipmentMail($lockedOrder))->afterCommit());
            }

            if ($next === Order::STATUS_CANCELLED && ! $lockedOrder->stock_restored_at) {
                foreach ($lockedOrder->items as $item) {
                    if (! $item->varian_produk_id) {
                        continue;
                    }
                    $variant = VarianProduk::query()->lockForUpdate()->find($item->varian_produk_id);
                    if (! $variant) {
                        continue;
                    }
                    $variant->increment('stok', $item->qty);
                    BarangMasuk::create([
                        'varian_produk_id' => $variant->id,
                        'user_id' => auth()->id(),
                        'jumlah' => $item->qty,
                        'tanggal' => today(),
                        'catatan' => 'Stok dikembalikan karena pesanan dibatalkan '.$lockedOrder->order_code,
                        'sumber' => 'order_batal',
                        'order_id' => $lockedOrder->id,
                    ]);
                }
                $lockedOrder->forceFill(['stock_restored_at' => now()])->save();
            }
        });

        return to_route('admin.orders.show', $order)->with('status', 'Pesanan berhasil diperbarui.');
    }

    public function togglePacked(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        abort_unless($item->order_id === $order->id, 404);
        if (! $order->isPaid() || ! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true)) {
            return back()->withErrors(['packing' => 'Pengepakan hanya dapat diperbarui untuk pesanan yang sudah dibayar dan belum dikirim.']);
        }

        $packed = $request->boolean('is_packed');
        $item->update(['is_packed' => $packed, 'packed_at' => $packed ? now() : null]);

        return to_route('admin.orders.show', $order)->with('status', 'Checklist pengepakan berhasil diperbarui.');
    }
}
