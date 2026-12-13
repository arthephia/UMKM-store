<?php

namespace App\Models;

use App\Support\Media;
use App\Support\Money;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produk extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kategori_id', 'nama_produk', 'slug', 'harga', 'berat', 'gambar_utama', 'video_url',
        'deskripsi', 'bahan', 'perawatan', 'size_guide', 'is_featured', 'status',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'berat' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /** Produk aktif yang kategorinya juga aktif — dasar semua query storefront. */
    public function scopeTampil(Builder $query): Builder
    {
        return $query->aktif()->whereHas('kategori', fn ($q) => $q->aktif());
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function varians(): HasMany
    {
        return $this->hasMany(VarianProduk::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getGambarUrlAttribute(): string
    {
        return Media::url($this->gambar_utama);
    }

    public function getTotalStokAttribute(): int
    {
        return (int) ($this->varians_sum_stok ?? $this->varians->sum('stok'));
    }

    /**
     * Data untuk modal Quick View (tanpa query tambahan: butuh relasi kategori & varians sudah dimuat).
     */
    public function quickViewPayload(): array
    {
        return [
            'name' => $this->nama_produk,
            'url' => route('products.show', $this),
            'price' => Money::idr($this->harga),
            'image' => $this->gambar_url,
            'category' => $this->kategori?->nama_kategori,
            'excerpt' => Str::limit(strip_tags((string) $this->deskripsi), 140),
            'variants' => $this->varians->map(fn ($v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'ukuran' => $v->ukuran,
                'warna' => $v->warna,
                'stok' => (int) $v->stok,
                'alert' => (int) $v->alert_at,
            ])->values()->all(),
        ];
    }
}
