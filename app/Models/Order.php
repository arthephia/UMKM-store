<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_FAILED = 'failed';

    /** Transisi status pengiriman yang valid (dipakai OrderService di Phase 5/6). */
    public const TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_PROCESSING, self::STATUS_CANCELLED],
        self::STATUS_PROCESSING => [self::STATUS_SHIPPED, self::STATUS_CANCELLED],
        self::STATUS_SHIPPED => [self::STATUS_COMPLETED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $fillable = [
        'user_id', 'order_code', 'nama_pembeli', 'email', 'phone', 'nama_penerima', 'phone_penerima',
        'alamat', 'provinsi', 'kota', 'kode_pos', 'catatan', 'kurir', 'layanan_kurir', 'nomor_resi',
        'berat_total', 'subtotal', 'ongkir', 'total',
        'midtrans_order_id', 'snap_token', 'snap_redirect_url', 'transaction_id', 'payment_type',
        'fraud_status', 'transaction_time', 'settlement_time', 'payment_status', 'status',
        'stock_restored_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'ongkir' => 'decimal:2',
            'total' => 'decimal:2',
            'transaction_time' => 'datetime',
            'settlement_time' => 'datetime',
            'stock_restored_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function canTransitionTo(string $next): bool
    {
        return in_array($next, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /** Tahap visual tracking: Confirmed → Preparing → In Transit → Delivered. */
    public function trackingStep(): ?int
    {
        if ($this->status === self::STATUS_CANCELLED || ! $this->isPaid()) {
            return null;
        }

        return match ($this->status) {
            self::STATUS_PENDING => 1,      // Confirmed (sudah dibayar)
            self::STATUS_PROCESSING => 2,   // Preparing
            self::STATUS_SHIPPED => 3,      // In Transit
            self::STATUS_COMPLETED => 4,    // Delivered
            default => null,
        };
    }

    /** Label status untuk pelanggan (gabungan status pembayaran + pengiriman). */
    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return 'Cancelled';
        }
        if ($this->payment_status === self::PAYMENT_FAILED) {
            return 'Payment failed';
        }
        if (! $this->isPaid()) {
            return 'Awaiting payment';
        }

        return match ($this->status) {
            self::STATUS_PENDING => 'Confirmed',
            self::STATUS_PROCESSING => 'Preparing',
            self::STATUS_SHIPPED => 'In Transit',
            self::STATUS_COMPLETED => 'Delivered',
            default => ucfirst($this->status),
        };
    }

    /** good | muted | bad — untuk warna label status. */
    public function statusTone(): string
    {
        if ($this->status === self::STATUS_CANCELLED || $this->payment_status === self::PAYMENT_FAILED) {
            return 'bad';
        }

        return $this->isPaid() ? 'good' : 'muted';
    }
}