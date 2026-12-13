<?php

namespace App\Console\Commands;

use App\Models\StoreSetting;
use Illuminate\Console\Command;

class ApplyStoreTheme extends Command
{
    protected $signature = 'store:theme {preset? : Kunci preset (kosongkan untuk melihat daftar)}';

    protected $description = 'Terapkan preset tema (warna) ke Store Settings. Antarmuka admin tersedia di Phase 5.';

    public function handle(): int
    {
        $presets = config('theme.presets');
        $key = $this->argument('preset');

        if (! $key || ! isset($presets[$key])) {
            if ($key) {
                $this->error("Preset \"{$key}\" tidak ditemukan.");
            }
            $this->line('Preset tersedia: '.implode(', ', array_keys($presets)));

            return $key ? self::FAILURE : self::SUCCESS;
        }

        $preset = $presets[$key];

        StoreSetting::current()->update([
            'theme_preset' => $key,
            'bg_color' => $preset['bg_color'],
            'surface_color' => $preset['surface_color'],
            'ink_color' => $preset['ink_color'],
            'accent_color' => $preset['accent_color'],
        ]);

        $this->info("Tema \"{$preset['label']}\" diterapkan.");

        return self::SUCCESS;
    }
}
