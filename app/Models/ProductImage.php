<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = ['produk_id', 'image_path', 'sort_order'];

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function getUrlAttribute(): string
    {
        return Media::url($this->image_path);
    }
}
