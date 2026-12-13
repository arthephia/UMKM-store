@props(['title'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $store->store_name }} Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root{ {!! $store->cssVariables() !!} }</style>
</head>
<body class="min-h-screen bg-[#f5f4f0] font-sans text-ink antialiased">
    <div x-data="{ navOpen: false }" class="min-h-screen lg:grid lg:grid-cols-[250px_1fr]">
        <aside :class="navOpen ? 'block' : 'hidden'" class="border-r border-ink/10 bg-ink px-5 py-6 text-white lg:sticky lg:top-0 lg:block lg:h-screen">
            <a href="{{ route('admin.dashboard') }}" class="block border-b border-white/15 pb-6">
                <span class="font-display text-3xl tracking-wide">{{ $store->store_name }}</span>
                <span class="mt-1 block text-[10px] uppercase tracking-[0.2em] text-white/55">Administrasi toko</span>
            </a>
            <nav class="mt-6 space-y-1" aria-label="Navigasi admin">
                @foreach ([
                    ['Dasbor', 'admin.dashboard', 'admin.dashboard'],
                    ['Produk', 'admin.products.index', 'admin.products.*'],
                    ['Kategori', 'admin.categories.index', 'admin.categories.*'],
                    ['Pesanan', 'admin.orders.index', 'admin.orders.*'],
                    ['Stok', 'admin.inventory.index', 'admin.inventory.*'],
                    ['Pengaturan toko', 'admin.settings.edit', 'admin.settings.*'],
                ] as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" @class([
                        'block px-3 py-2.5 text-sm transition hover:bg-white/10',
                        'bg-white/15 text-white' => request()->routeIs($pattern),
                        'text-white/70' => ! request()->routeIs($pattern),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="mt-10 border-t border-white/15 pt-5 text-sm">
                <a href="{{ route('home') }}" class="block py-2 text-white/70 hover:text-white">Lihat toko</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="py-2 text-white/70 hover:text-white" type="submit">Keluar</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0">
            <header class="flex h-[72px] items-center justify-between border-b border-ink/10 bg-bg px-5 sm:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" class="lg:hidden" @click="navOpen = !navOpen" aria-label="Buka atau tutup menu admin">
                        <x-store.icon name="menu" class="h-6 w-6" />
                    </button>
                    <span class="text-xs uppercase tracking-[0.15em] text-ink/60">Admin / {{ $title }}</span>
                </div>
                <span class="text-sm">{{ auth()->user()->name }}</span>
            </header>
            <main class="mx-auto max-w-[1500px] px-5 py-8 sm:px-8 lg:px-10 lg:py-10">
                @if (session('status'))
                    <div class="mb-6 border border-accent/20 bg-white px-4 py-3 text-sm text-accent" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-6 border border-red-300 bg-white px-4 py-3 text-sm text-red-800" role="alert">
                        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
