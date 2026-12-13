@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    {{-- viewport-fit tidak perlu; layout responsif murni lewat Tailwind --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' — ' : '' }}{{ $store->store_name }}</title>
    @if (filled($description))
        <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 160) }}">
    @endif
    @if ($store->logoSrc())
        <link rel="icon" href="{{ $store->logoSrc() }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Tema white-label: nilai dari tabel store_settings (hex tervalidasi di StoreSetting::cssVariables) --}}
    <style>:root{ {!! $store->cssVariables() !!} }</style>
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-bg focus:px-3 focus:py-2">Lewati ke konten</a>

    <x-store.header />
    <x-store.flash />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <x-store.footer />
    <x-store.quick-view />
</body>
</html>
