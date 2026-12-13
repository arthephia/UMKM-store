@php
    $keep = request()->except('page');
    $crumbs = ['Home' => route('home')];
    if ($kategoriAktif) {
        $crumbs['Shop'] = route('shop.index');
        $crumbs[$kategoriAktif->nama_kategori] = null;
    } else {
        $crumbs['Shop'] = null;
    }
    $judul = $kategoriAktif ? $kategoriAktif->nama_kategori : ($q !== '' ? 'Hasil untuk “'.$q.'”' : 'All Products');
@endphp
<x-layouts.store :title="$judul" :description="$store->tagline">
    <div class="mx-auto max-w-[1440px] px-6 pb-4 pt-7 lg:px-16" x-data="{ filters: false }">
        <x-store.breadcrumb :items="$crumbs" />

        <h1 class="mt-8 font-display text-4xl leading-tight text-ink lg:mt-10 lg:text-[44px]">{{ $judul }}</h1>
        @if (filled($store->tagline))
            <p class="mt-2 text-[15px] text-ink/70">{{ $store->tagline }}</p>
        @endif

        {{-- Satu form GET untuk pencarian, sortir, dan seluruh filter --}}
        <form id="shop-form" method="GET" action="{{ route('shop.index') }}" role="search"
              class="mt-8 flex flex-col gap-3 lg:mt-12 lg:flex-row lg:items-center">
            @if ($kategoriAktif)
                <input type="hidden" name="kategori" value="{{ $kategoriAktif->slug }}">
            @endif
            <label for="shop-q" class="sr-only">Cari produk</label>
            <input id="shop-q" type="search" name="q" value="{{ $q }}" placeholder="Search products, materials, or SKU"
                   class="h-[52px] w-full border-0 border-b border-ink/15 bg-white px-[18px] text-[15px] text-ink placeholder:text-ink/60 focus:border-accent focus:ring-0 lg:max-w-[880px] lg:flex-1">
            <x-store.button type="submit" class="lg:w-[180px]">Search</x-store.button>

            <div class="flex items-center gap-2 text-xs text-ink lg:ml-4">
                <label for="shop-sort" class="whitespace-nowrap">Sort:</label>
                <select id="shop-sort" name="sort" onchange="this.form.submit()"
                        class="cursor-pointer border-0 bg-transparent py-1 pl-0 pr-7 text-xs focus:ring-0">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="mt-8 flex items-center justify-between lg:hidden">
            <button type="button" @click="filters = !filters" class="flex items-center gap-2 text-sm font-medium" :aria-expanded="filters">
                Filters <x-store.icon name="chevron-down" class="h-4 w-4 transition-transform" ::class="filters && 'rotate-180'" />
            </button>
            <p class="text-xs text-ink/70">{{ $produks->total() }} produk</p>
        </div>

        <div class="mt-6 grid gap-10 lg:mt-12 lg:grid-cols-[240px_1fr] lg:gap-[46px]">
            {{-- Sidebar filter --}}
            <aside :class="filters ? 'block' : 'hidden lg:block'" aria-label="Filter produk">
                <p class="text-xs uppercase text-ink/70">Categories</p>
                <ul class="mt-5 space-y-3.5 text-sm font-medium">
                    <li>
                        <a href="{{ route('shop.index', array_diff_key($keep, ['kategori' => 1])) }}"
                           @class(['hover:underline', 'underline underline-offset-4' => ! $kategoriAktif])>All products</a>
                    </li>
                    @foreach ($kategoris as $kategori)
                        <li>
                            <a href="{{ route('shop.index', array_merge($keep, ['kategori' => $kategori->slug])) }}"
                               @class(['flex justify-between gap-2 hover:underline', 'underline underline-offset-4' => $kategoriAktif?->id === $kategori->id])>
                                <span>{{ $kategori->nama_kategori }}</span>
                                <span class="text-xs font-normal text-ink/60">{{ $kategori->produks_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <hr class="my-7 border-ink/15">

                <p class="text-xs uppercase text-ink/70">Price range (Rp)</p>
                <div class="mt-4 flex items-center gap-2 text-[15px]">
                    <label class="sr-only" for="f-min">Harga minimum</label>
                    <input id="f-min" form="shop-form" type="number" inputmode="numeric" min="0" name="min" value="{{ $filters['min'] }}" placeholder="0"
                           class="h-10 w-full border border-ink/15 bg-white px-3 text-sm focus:border-accent focus:ring-0">
                    <span class="text-ink/50">–</span>
                    <label class="sr-only" for="f-max">Harga maksimum</label>
                    <input id="f-max" form="shop-form" type="number" inputmode="numeric" min="0" name="max" value="{{ $filters['max'] }}" placeholder="Maks"
                           class="h-10 w-full border border-ink/15 bg-white px-3 text-sm focus:border-accent focus:ring-0">
                </div>

                <label class="mt-6 flex cursor-pointer items-center gap-3 text-[15px]">
                    <input form="shop-form" type="checkbox" name="stok" value="1" @checked($filters['stok'])
                           class="h-4 w-4 border-ink/30 text-accent focus:ring-accent">
                    In Stock only
                </label>

                <div class="mt-6 flex items-center gap-4">
                    <x-store.button form="shop-form" type="submit" size="sm" class="flex-1">Apply</x-store.button>
                    @if ($hasFilter)
                        <a href="{{ route('shop.index') }}" class="text-xs text-ink/70 underline underline-offset-4 hover:text-ink">Reset</a>
                    @endif
                </div>
            </aside>

            {{-- Grid produk --}}
            <section aria-label="Daftar produk">
                <p class="hidden text-xs text-ink/70 lg:block">{{ $produks->total() }} considered {{ $produks->total() === 1 ? 'essential' : 'essentials' }}</p>

                @if ($produks->isEmpty())
                    <div class="mt-10 border border-ink/15 bg-surface p-10 text-center">
                        <p class="font-display text-3xl text-ink">Tidak ada produk yang cocok.</p>
                        <p class="mt-2 text-sm text-ink/70">Coba kata kunci lain atau hapus beberapa filter.</p>
                        <x-store.button class="mt-6" variant="secondary" :href="route('shop.index')">Lihat semua produk</x-store.button>
                    </div>
                @else
                    <div class="mt-5 grid grid-cols-1 gap-x-8 gap-y-12 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($produks as $produk)
                            <x-store.product-card :produk="$produk" />
                        @endforeach
                    </div>

                    <div class="mt-14">{{ $produks->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.store>
