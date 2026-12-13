<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'varian_produk_id', 'nama_produk', 'sku', 'ukuran', 'warna', 'gambar',
        'qty', 'harga', 'subtotal', 'is_packed', 'packed_at',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'qty' => 'integer',
            'is_packed' => 'boolean',
            'packed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(VarianProduk::class, 'varian_produk_id');
    }

    public function getGambarUrlAttribute(): string
    {
        return Media::url($this->gambar);
    }
}
