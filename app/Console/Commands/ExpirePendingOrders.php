<?php

namespace App\Console\Commands;

use App\Mail\OrderPaymentStatusMail;
use App\Models\BarangMasuk;
use App\Models\Order;
use App\Models\VarianProduk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending';

    protected $description = 'Cancel expired unpaid orders and restore their reserved stock';

    public function handle(): int
    {
        $expirationMinutes = (int) config('orders.pending_expiration_minutes', 1440);
        if ($expirationMinutes < 1) {
            throw new InvalidArgumentException('ORDER_PENDING_EXPIRATION_MINUTES must be at least 1.');
        }

        $cutoff = now()->subMinutes($expirationMinutes);
        $expiredCount = 0;

        Order::query()
            ->where('payment_status', Order::PAYMENT_PENDING)
            ->where('status', Order::STATUS_PENDING)
            ->whereNull('stock_restored_at')
            ->where('created_at', '<=', $cutoff)
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($cutoff, &$expiredCount): void {
                foreach ($orders as $candidate) {
                    $expired = DB::transaction(function () use ($candidate, $cutoff): bool {
                        $order = Order::query()->lockForUpdate()->find($candidate->id);
                        if (! $order
                            || $order->payment_status !== Order::PAYMENT_PENDING
                            || $order->status !== Order::STATUS_PENDING
                            || $order->stock_restored_at
                            || $order->created_at->gt($cutoff)) {
                            return false;
                        }

                        $order->forceFill([
                            'payment_status' => Order::PAYMENT_FAILED,
                            'status' => Order::STATUS_CANCELLED,
                        ])->save();

                        foreach ($order->items as $item) {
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
                                'jumlah' => $item->qty,
                                'tanggal' => today(),
                                'catatan' => 'Stok dikembalikan karena pesanan kedaluwarsa '.$order->order_code,
                                'sumber' => 'order_batal',
                                'order_id' => $order->id,
                            ]);
                        }

                        $order->forceFill(['stock_restored_at' => now()])->save();
                        Mail::to($order->email)->queue((new OrderPaymentStatusMail($order))->afterCommit());

                        return true;
                    });

                    $expiredCount += (int) $expired;
                }
            });

        $this->info("Expired {$expiredCount} pending order(s).");

        return self::SUCCESS;
    }
}
