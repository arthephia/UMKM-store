@php
    $bagCount = app(\App\Services\CartService::class)->count();
    $ordersUrl = \Illuminate\Support\Facades\Route::has('orders.index') ? route('orders.index') : null;
    $adminUrl = \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : null;
    $links = [
        ['label' => 'Shop', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Collections', 'url' => route('shop.index'), 'active' => request()->routeIs('shop.*', 'products.*')],
        ['label' => 'Our Story', 'url' => route('story'), 'active' => request()->routeIs('story')],
        ['label' => 'Reviews', 'url' => route('faq'), 'active' => request()->routeIs('faq')],
    ];
    $linkClass = 'text-sm font-medium text-ink underline-offset-8 hover:underline';
@endphp
<header x-data="{ open: false, search: false }" @keydown.escape.window="open = false; search = false" class="bg-bg">
    @if (filled($store->announcement_text))
        <div class="bg-[#67b9d2] px-4 py-[7px] text-center text-[11px] leading-[1.4] text-ink">{{ $store->announcement_text }}</div>
    @endif

    <div class="mx-auto max-w-[1440px] px-6 lg:px-16">
        <div class="relative flex h-[72px] items-center justify-between border-b border-ink/15 lg:h-[82px]">
            {{-- Logo / nama toko --}}
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-ink" aria-label="{{ $store->store_name }}">
                @if ($store->logoSrc())
                    <img src="{{ $store->logoSrc() }}" alt="" class="h-8 w-auto">
                @endif
                <span class="text-xl font-medium uppercase tracking-wide lg:text-[26px]">{{ $store->store_name }}</span>
            </a>

            {{-- Navigasi utama (desktop) --}}
            <nav class="absolute left-1/2 hidden -translate-x-1/2 gap-10 lg:flex" aria-label="Utama">
                @foreach ($links as $link)
                    <a href="{{ $link['url'] }}" class="{{ $linkClass }}"
                       @if ($link['active']) aria-current="page" @endif
                       :class="{ 'underline': {{ $link['active'] ? 'true' : 'false' }} && !search }">{{ $link['label'] }}</a>
                @endforeach
            </nav>

            {{-- Utilitas kanan --}}
            <div class="flex items-center gap-5 lg:gap-6">
                <button type="button" @click="search = !search; open = false" class="flex items-center gap-1.5 {{ $linkClass }}" :class="{ 'underline': search }" :aria-expanded="search">
                    <x-store.icon name="search" class="h-[18px] w-[18px] lg:hidden" />
                    <span class="hidden lg:inline">Search</span>
                    <span class="sr-only lg:hidden">Search</span>
                </button>

                <a href="{{ route('bag.index') }}" class="flex items-center gap-1.5 {{ $linkClass }}" aria-label="Bag, {{ $bagCount }} item">
                    <x-store.icon name="shopping-bag" class="h-[18px] w-[18px] lg:hidden" />
                    <span class="hidden lg:inline">Bag</span>
                    <span>({{ $bagCount }})</span>
                </a>

                {{-- Profil / login (desktop) --}}
                <div class="hidden lg:block">
                    @auth
                        <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
                            <button type="button" @click="menu = !menu" class="flex items-center gap-1 {{ $linkClass }}" :aria-expanded="menu">
                                Account
                                <x-store.icon name="chevron-down" class="h-3.5 w-3.5" />
                            </button>
                            <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 top-full z-40 mt-3 w-52 border border-ink/15 bg-bg py-2 text-sm">
                                <p class="truncate border-b border-ink/15 px-4 pb-2 pt-1 text-xs text-ink/70">{{ auth()->user()->name }}</p>
                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 hover:bg-surface">Overview</a>
                                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 hover:bg-surface">Profile &amp; addresses</a>
                                @if ($ordersUrl)
                                    <a href="{{ $ordersUrl }}" class="block px-4 py-2 hover:bg-surface">My Orders</a>
                                @endif
                                @if (auth()->user()->isAdmin() && $adminUrl)
                                    <a href="{{ $adminUrl }}" class="block px-4 py-2 hover:bg-surface">Admin Dashboard</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="block w-full px-4 py-2 text-left hover:bg-surface">Log out</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="{{ $linkClass }}">Login</a>
                    @endauth
                </div>

                {{-- Tombol menu (mobile) --}}
                <button type="button" @click="open = !open; search = false" class="lg:hidden" :aria-expanded="open" aria-label="Menu">
                    <x-store.icon name="menu" class="h-6 w-6" x-show="!open" />
                    <x-store.icon name="x" class="h-6 w-6" x-show="open" x-cloak />
                </button>
            </div>
        </div>

        {{-- Panel pencarian --}}
        <div x-show="search" x-cloak x-transition.opacity class="border-b border-ink/15 py-4">
            <form action="{{ route('shop.index') }}" method="GET" class="flex gap-3" role="search">
                <label for="header-search" class="sr-only">Cari produk</label>
                <input id="header-search" type="search" name="q" placeholder="Cari produk, bahan, atau SKU" x-effect="if (search) $nextTick(() => $el.focus())"
                       class="h-12 flex-1 border-0 border-b border-ink/15 bg-white px-4 text-[15px] text-ink placeholder:text-ink/60 focus:border-accent focus:ring-0">
                <x-store.button type="submit">Search</x-store.button>
            </form>
        </div>

        {{-- Menu mobile --}}
        <nav x-show="open" x-cloak x-transition.opacity class="border-b border-ink/15 py-4 lg:hidden" aria-label="Menu mobile">
            <ul class="space-y-1 text-base">
                @foreach ($links as $link)
                    <li><a href="{{ $link['url'] }}" @class(['block py-2.5 font-medium', 'text-accent' => $link['active']])>{{ $link['label'] }}</a></li>
                @endforeach
                @auth
                    <li><a href="{{ route('dashboard') }}" class="block py-2.5 font-medium">Account</a></li>
                    @if ($ordersUrl)
                        <li><a href="{{ $ordersUrl }}" class="block py-2.5 font-medium">My Orders</a></li>
                    @endif
                    <li><a href="{{ route('profile.edit') }}" class="block py-2.5 font-medium">Profile &amp; addresses</a></li>
                    @if (auth()->user()->isAdmin() && $adminUrl)
                        <li><a href="{{ $adminUrl }}" class="block py-2.5 font-medium">Admin Dashboard</a></li>
                    @endif
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full py-2.5 text-left font-medium">Log out</button>
                        </form>
                    </li>
                @else
                    <li><a href="{{ route('login') }}" class="block py-2.5 font-medium">Login</a></li>
                @endauth
            </ul>
        </nav>
    </div>
</header>
