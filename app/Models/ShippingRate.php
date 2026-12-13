<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = ['provinsi', 'kurir', 'layanan', 'tarif_per_kg', 'tarif_minimum', 'estimasi', 'is_active'];

    protected function casts(): array
    {
        return [
            'tarif_per_kg' => 'decimal:2',
            'tarif_minimum' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
