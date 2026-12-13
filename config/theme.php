<?php

/*
 | Preset tema white-label & pilihan tipografi.
 | Nilai warna disalin ke tabel store_settings saat admin memilih preset
 | (atau diubah manual per warna). Semua komponen UI hanya memakai CSS variables.
 */
return [
    'presets' => [
        'editorial-forest' => [
            'label' => 'Editorial Forest',
            'bg_color' => '#FAF9F6',
            'surface_color' => '#F3F1EC',
            'ink_color' => '#1C1E1B',
            'accent_color' => '#2D4233',
        ],
        'orange-green' => [
            'label' => 'Orange & Green',
            'bg_color' => '#FFF8EF',
            'surface_color' => '#FCEBD3',
            'ink_color' => '#1F3A2B',
            'accent_color' => '#D9641E',
        ],
        'warm-nude' => [
            'label' => 'Warm Nude',
            'bg_color' => '#FAF4EF',
            'surface_color' => '#F0E4DA',
            'ink_color' => '#3B2F2A',
            'accent_color' => '#B5836B',
        ],
        // Warna persis dari prototype Figma ("Common"). Aktifkan: php artisan store:theme common
        'common' => [
            'label' => 'Common (Figma)',
            'bg_color' => '#FAF9F6',
            'surface_color' => '#EAEDE6',
            'ink_color' => '#252A26',
            'accent_color' => '#435747',
        ],
    ],

    'default_preset' => 'common',

    // 'stack' = font isi, 'display' = font judul besar.
    // Inter dan Cormorant Garamond di-bundle lewat npm (tanpa CDN); sisanya font sistem.
    'typography' => [
        'inter' => [
            'label' => 'Inter + Cormorant Garamond (sesuai Figma)',
            'stack' => "'Inter Variable', 'Inter', ui-sans-serif, system-ui, sans-serif",
            'display' => "'Cormorant Garamond', Georgia, 'Times New Roman', serif",
        ],
        'inter-only' => [
            'label' => 'Inter saja',
            'stack' => "'Inter Variable', 'Inter', ui-sans-serif, system-ui, sans-serif",
            'display' => "'Inter Variable', 'Inter', ui-sans-serif, system-ui, sans-serif",
        ],
        'editorial-serif' => [
            'label' => 'Editorial Serif',
            'stack' => "Georgia, 'Times New Roman', ui-serif, serif",
            'display' => "Georgia, 'Times New Roman', ui-serif, serif",
        ],
        'system-sans' => [
            'label' => 'System Sans',
            'stack' => "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif",
            'display' => "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif",
        ],
    ],
];
