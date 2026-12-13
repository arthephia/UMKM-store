<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VarianProduk extends Model
{
    public const IN_STOCK = 'In Stock';
    public const LOW_STOCK = 'Low Stock';
    public const OUT_OF_STOCK = 'Out of Stock';

    protected $fillable = ['produk_id', 'ukuran', 'warna', 'sku', 'stok', 'alert_at'];

    protected function casts(): array
    {
        return ['stok' => 'integer', 'alert_at' => 'integer'];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class)->withTrashed();
    }

    public function barangMasuks(): HasMany
    {
        return $this->hasMany(BarangMasuk::class);
    }

    public function barangKeluars(): HasMany
    {
        return $this->hasMany(BarangKeluar::class);
    }

    public function getStatusStokAttribute(): string
    {
        if ($this->stok <= 0) {
            return self::OUT_OF_STOCK;
        }

        return $this->stok <= $this->alert_at ? self::LOW_STOCK : self::IN_STOCK;
    }

    public function getLabelAttribute(): string
    {
        return collect([$this->ukuran, $this->warna])->filter()->implode(' / ') ?: 'Standard';
    }
}
