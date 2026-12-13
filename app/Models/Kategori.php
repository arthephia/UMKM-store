<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    protected $table = 'kategories';

    protected $fillable = ['nama_kategori', 'slug', 'status'];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function produks(): HasMany
    {
        return $this->hasMany(Produk::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
