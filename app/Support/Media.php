<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class Media
{
    public const PLACEHOLDER = 'images/placeholders/product-1.svg';

    /**
     * Ubah path tersimpan menjadi URL.
     * - null/kosong  -> placeholder lokal
     * - http(s)://   -> dipakai apa adanya
     * - images/...   -> aset publik (public/images)
     * - lainnya      -> file upload di disk "public" (storage:link)
     */
    public static function url(?string $path, string $fallback = self::PLACEHOLDER): string
    {
        if (blank($path)) {
            return asset($fallback);
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }
}
