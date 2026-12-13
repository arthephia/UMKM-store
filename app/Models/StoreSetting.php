<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StoreSetting extends Model
{
    public const CACHE_KEY = 'store_settings.current';

    protected $fillable = [
        'store_name', 'tagline', 'logo_url', 'hero_image', 'hero_title', 'about_image',
        'theme_preset', 'bg_color', 'surface_color', 'ink_color', 'accent_color', 'typography',
        'whatsapp_number', 'contact_email', 'address', 'social_media',
        'story_content', 'operational_info', 'announcement_text', 'brand_pillars',
    ];

    protected function casts(): array
    {
        return ['social_media' => 'array', 'brand_pillars' => 'array'];
    }

    protected static function booted(): void
    {
        $forget = function () {
            Cache::forget(self::CACHE_KEY);
            app()->forgetInstance('store.settings');
        };
        static::saved($forget);
        static::deleted($forget);
    }

    /** Satu toko per instalasi: selalu baris pertama. */
    public static function current(): self
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            return static::query()->first() ?? static::query()->create([]);
        });
    }

    /** Nomor WhatsApp dalam format internasional tanpa simbol (62812...). */
    public function whatsappDigits(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number);
        if (blank($digits)) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $number = $this->whatsappDigits();
        if (! $number) {
            return null;
        }

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }

    public function logoSrc(): ?string
    {
        return $this->logo_url ? Media::url($this->logo_url) : null;
    }

    public function heroSrc(): string
    {
        return Media::url($this->hero_image, 'images/placeholders/hero.svg');
    }

    public function aboutSrc(): string
    {
        return Media::url($this->about_image, 'images/placeholders/about.svg');
    }

    /**
     * Isi blok <style>:root { ... } — nilai warna dari database.
     * Menyediakan versi hex dan versi "r g b" agar Tailwind bisa memakai opacity (bg-ink/10).
     */
    public function cssVariables(): string
    {
        $colors = [
            'bg' => $this->bg_color,
            'surface' => $this->surface_color,
            'ink' => $this->ink_color,
            'accent' => $this->accent_color,
        ];

        $css = '';
        foreach ($colors as $name => $hex) {
            $hex = $this->sanitizeHex($hex);
            [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
            $css .= "--color-{$name}: {$hex};--color-{$name}-rgb: {$r} {$g} {$b};";
        }

        $fonts = config('theme.typography');
        $stack = $fonts[$this->typography]['stack'] ?? $fonts['inter']['stack'];
        $css .= '--font-sans: '.$stack.';';
        $css .= '--font-display: '.($fonts[$this->typography]['display'] ?? $fonts['inter']['display']).';';

        return $css;
    }

    /** @return array<int, array{title: string, text: string}> tepat 3 pilar brand */
    public function pillars(): array
    {
        $items = collect($this->brand_pillars ?: config('storefront.default_pillars'))
            ->filter(fn ($p) => filled($p['title'] ?? null))
            ->take(3)
            ->values()
            ->all();

        return $items ?: config('storefront.default_pillars');
    }

    /** story_content dipecah per paragraf (pemisah baris kosong). */
    public function storyParagraphs(): array
    {
        return array_values(array_filter(
            preg_split('/\R{2,}/', trim((string) $this->story_content)) ?: [],
            fn ($p) => filled(trim($p))
        ));
    }

    private function sanitizeHex(?string $hex): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $hex) ? strtolower($hex) : '#000000';
    }
}
