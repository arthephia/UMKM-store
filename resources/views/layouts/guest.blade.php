{{--
    Layout halaman autentikasi, mengikuti Figma "Admin sign in": foto di kiri dengan kartu gelap,
    formulir di kanan. Tanpa header/footer toko supaya fokus pada form.
    Pemakaian: <x-guest-layout heading="Welcome back." subtitle="..."> ... <x-slot:footer>...</x-slot:footer> </x-guest-layout>
    Foto kiri = Hero image dari Store Settings; teks kartu = tagline toko.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $attributes->get('heading') ? trim($attributes->get('heading'), '.').' — ' : '' }}{{ $store->store_name }}</title>
    @if ($store->logoSrc())
        <link rel="icon" href="{{ $store->logoSrc() }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root{ {!! $store->cssVariables() !!} }</style>
</head>
<body class="bg-bg text-ink antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">

        {{-- Panel foto (desktop) --}}
        <aside class="relative hidden bg-surface lg:block" aria-hidden="true">
            <img src="{{ $store->heroSrc() }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute bottom-12 left-12 right-12 max-w-[420px] bg-ink p-8 text-white xl:p-10">
                <p class="text-[11px] uppercase tracking-wider text-white/70">{{ $store->store_name }}</p>
                @if (filled($store->tagline))
                    <p class="mt-6 font-display text-4xl leading-[1.25] xl:text-[40px]">{{ $store->tagline }}</p>
                @endif
            </div>
        </aside>

        {{-- Panel formulir --}}
        <main class="flex min-h-screen flex-col px-6 py-8 sm:px-12 lg:px-[72px] lg:py-12">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-ink" aria-label="{{ $store->store_name }}">
                @if ($store->logoSrc())
                    <img src="{{ $store->logoSrc() }}" alt="" class="h-8 w-auto">
                @endif
                <span class="text-xl font-medium uppercase tracking-wide">{{ $store->store_name }}</span>
            </a>

            <div class="mx-auto flex w-full max-w-[400px] flex-1 flex-col justify-center py-12">
                @if ($attributes->get('heading'))
                    <h1 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">{{ $attributes->get('heading') }}</h1>
                @endif
                @if ($attributes->get('subtitle'))
                    <p class="mt-3 text-[15px] leading-relaxed text-ink/70">{{ $attributes->get('subtitle') }}</p>
                @endif

                <div class="mt-10">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="mt-8 text-sm text-ink/70">{{ $footer }}</div>
                @endisset
            </div>

            <div class="mx-auto w-full max-w-[400px]">
                <x-store.button variant="secondary" :href="route('home')" class="w-full">
                    <x-store.icon name="arrow-left" /> Back to storefront
                </x-store.button>
            </div>
        </main>
    </div>
</body>
</html>
