@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'size' => 'md'])
@php
    $base = 'inline-flex %SIZE% items-center justify-center gap-2 px-5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-bg disabled:cursor-not-allowed disabled:opacity-50';
    $styles = [
        'primary' => 'bg-accent text-white hover:bg-accent/90',
        'secondary' => 'border border-ink/15 bg-bg text-ink hover:bg-surface',
    ];
    $height = $size === 'sm' ? 'h-10' : 'h-12';
    $class = str_replace('%SIZE%', $height, $base).' '.($styles[$variant] ?? $styles['primary']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
