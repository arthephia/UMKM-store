<?php

namespace App\Http\Controllers;

use App\Mail\OrderPaymentStatusMail;
use App\Models\BarangMasuk;
use App\Models\Order;
use App\Models\VarianProduk;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $notification = $request->validate([
            'order_id' => ['required', 'string', 'max:64'],
            'status_code' => ['required', 'string', 'regex:/^\d{3}$/'],
            'gross_amount' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_status' => ['required', 'string', 'max:30'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'payment_type' => ['nullable', 'string', 'max:50'],
            'fraud_status' => ['nullable', 'string', 'max:30'],
            'transaction_time' => ['nullable', 'date'],
            'settlement_time' => ['nullable', 'date'],
        ]);

        if (! $midtrans->hasValidSignature(
            $notification['order_id'],
            $notification['status_code'],
            $notification['gross_amount'],
            $notification['signature_key']
        )) {
            Log::warning('Rejected Midtrans notification with an invalid signature.', [
                'order_id' => $notification['order_id'],
            ]);

            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $order = Order::query()
            ->where('midtrans_order_id', $notification['order_id'])
            ->first();

        if (! $order) {
            Log::warning('Received a Midtrans notification for an unknown order.', [
                'order_id' => $notification['order_id'],
            ]);

            return response()->json(['message' => 'Order not found.'], 404);
        }

        if (! $this->amountsMatch($order->total, $notification['gross_amount'])) {
            Log::warning('Rejected Midtrans notification with an amount mismatch.', [
                'order_id' => $order->midtrans_order_id,
                'expected_amount' => $order->total,
                'received_amount' => $notification['gross_amount'],
            ]);

            return response()->json(['message' => 'Amount does not match the order.'], 422);
        }

        DB::transaction(function () use ($notification, $order) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $metadata = array_filter([
                'transaction_id' => $notification['transaction_id'] ?? null,
                'payment_type' => $notification['payment_type'] ?? null,
                'fraud_status' => $notification['fraud_status'] ?? null,
                'transaction_time' => $notification['transaction_time'] ?? null,
                'settlement_time' => $notification['settlement_time'] ?? null,
            ], fn ($value) => $value !== null && $value !== '');

            $status = strtolower($notification['transaction_status']);
            $fraudStatus = strtolower((string) ($notification['fraud_status'] ?? ''));
            $isSuccess = $status === 'settlement' || ($status === 'capture' && $fraudStatus === 'accept');
            $isFailure = in_array($status, ['deny', 'cancel', 'expire'], true)
                || ($status === 'capture' && $fraudStatus === 'deny');

            if ($isSuccess) {
                if ($lockedOrder->isPaid()) {
                    $lockedOrder->forceFill($metadata)->save();

                    return;
                }

                if ($lockedOrder->stock_restored_at || $lockedOrder->status === Order::STATUS_CANCELLED
                    || $lockedOrder->payment_status === Order::PAYMENT_FAILED) {
                    Log::warning('Ignored a late Midtrans success notification for a cancelled order.', [
                        'order_id' => $lockedOrder->midtrans_order_id,
                        'transaction_status' => $status,
                    ]);
                    $lockedOrder->forceFill($metadata)->save();

                    return;
                }

                $lockedOrder->forceFill(array_merge($metadata, [
                    'payment_status' => Order::PAYMENT_PAID,
                ]))->save();
                Mail::to($lockedOrder->email)->queue((new OrderPaymentStatusMail($lockedOrder))->afterCommit());

                return;
            }

            if ($isFailure) {
                if ($lockedOrder->isPaid()) {
                    Log::warning('Ignored a Midtrans failure notification for an already paid order.', [
                        'order_id' => $lockedOrder->midtrans_order_id,
                        'transaction_status' => $status,
                    ]);
                    $lockedOrder->forceFill($metadata)->save();

                    return;
                }

                $paymentStatusChanged = $lockedOrder->payment_status !== Order::PAYMENT_FAILED;
                $lockedOrder->forceFill(array_merge($metadata, [
                    'payment_status' => Order::PAYMENT_FAILED,
                    'status' => Order::STATUS_CANCELLED,
                ]))->save();

                if (! $lockedOrder->stock_restored_at) {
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
                            'jumlah' => $item->qty,
                            'tanggal' => today(),
                            'catatan' => 'Stok dikembalikan karena pembayaran '.$status.' untuk pesanan '.$lockedOrder->order_code,
                            'sumber' => 'order_batal',
                            'order_id' => $lockedOrder->id,
                        ]);
                    }

                    $lockedOrder->forceFill(['stock_restored_at' => now()])->save();
                }

                if ($paymentStatusChanged) {
                    Mail::to($lockedOrder->email)->queue((new OrderPaymentStatusMail($lockedOrder))->afterCommit());
                }

                return;
            }

            if ($status === 'pending') {
                if (! $lockedOrder->isPaid() && ! $lockedOrder->stock_restored_at
                    && $lockedOrder->status !== Order::STATUS_CANCELLED) {
                    $lockedOrder->forceFill($metadata)->save();
                }

                return;
            }

            Log::notice('Received an unhandled Midtrans transaction status.', [
                'order_id' => $lockedOrder->midtrans_order_id,
                'transaction_status' => $status,
            ]);
            $lockedOrder->forceFill($metadata)->save();
        });

        return response()->json(['message' => 'Notification processed.']);
    }

    private function amountsMatch(string $expected, string $received): bool
    {
        return $this->minorUnits($expected) !== null
            && $this->minorUnits($expected) === $this->minorUnits($received);
    }

    private function minorUnits(string $amount): ?int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
