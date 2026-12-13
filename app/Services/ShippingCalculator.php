<?php

namespace App\Services;

use App\Models\ShippingRate;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ShippingCalculator
{
    public function provinces(): Collection
    {
        return ShippingRate::aktif()
            ->where('provinsi', '<>', '*')
            ->orderBy('provinsi')
            ->distinct()
            ->pluck('provinsi');
    }

    public function ratesWithAmounts(int $weightGrams): Collection
    {
        return ShippingRate::aktif()
            ->orderBy('provinsi')
            ->orderBy('kurir')
            ->orderBy('layanan')
            ->get()
            ->map(fn (ShippingRate $rate) => $this->option($rate, $weightGrams));
    }

    public function quotesForProvince(string $province, int $weightGrams): Collection
    {
        if (blank($province)) {
            return collect();
        }

        $normalizedProvince = Str::lower(trim($province));
        $rates = ShippingRate::aktif()
            ->whereRaw('LOWER(provinsi) = ?', [$normalizedProvince])
            ->orderBy('kurir')
            ->orderBy('layanan')
            ->get();

        if ($rates->isEmpty()) {
            $rates = ShippingRate::aktif()
                ->where('provinsi', '*')
                ->orderBy('kurir')
                ->orderBy('layanan')
                ->get();
        }

        return $rates->map(fn (ShippingRate $rate) => $this->option($rate, $weightGrams));
    }

    public function isAvailableForProvince(ShippingRate $rate, string $province): bool
    {
        return $this->quotesForProvince($province, 0)
            ->contains(fn (array $quote) => $quote['id'] === $rate->id);
    }

    public function amount(ShippingRate $rate, int $weightGrams): int
    {
        $chargeableKilograms = $weightGrams > 0 ? (int) ceil($weightGrams / 1000) : 0;
        $calculated = $chargeableKilograms * (float) $rate->tarif_per_kg;

        return (int) ceil(max((float) $rate->tarif_minimum, $calculated));
    }

    private function option(ShippingRate $rate, int $weightGrams): array
    {
        return [
            'id' => $rate->id,
            'province' => $rate->provinsi,
            'carrier' => $rate->kurir,
            'service' => $rate->layanan,
            'amount' => $this->amount($rate, $weightGrams),
            'estimate' => $rate->estimasi,
        ];
    }
}
