@php
    $variants = $produk->varians->map(fn ($v) => [
        'id' => $v->id, 'sku' => $v->sku, 'ukuran' => $v->ukuran, 'warna' => $v->warna,
        'stok' => (int) $v->stok, 'alert' => (int) $v->alert_at,
    ])->values();

    $images = collect([$produk->gambar_url])->merge($produk->images->map->url)->unique()->values();

    // Video: YouTube (embed), berkas mp4/webm, atau tautan biasa.
    $videoUrl = filled($produk->video_url) ? \App\Support\Media::url($produk->video_url) : null;
    $embed = null; $videoFile = null;
    if ($videoUrl) {
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~i', $videoUrl, $m)) {
            $embed = 'https://www.youtube-nocookie.com/embed/'.$m[1].'?autoplay=1&rel=0';
        } elseif (preg_match('~\.(mp4|webm)(\?.*)?$~i', $videoUrl)) {
            $videoFile = $videoUrl;
        }
    }

    $waBase = $store->whatsappDigits() ? 'https://wa.me/'.$store->whatsappDigits().'?text=' : null;
    $kategori = $produk->kategori;
    $crumbs = [
        'Home' => route('home'),
        'Shop' => route('shop.index'),
        $kategori->nama_kategori => route('shop.index', ['kategori' => $kategori->slug]),
        $produk->nama_produk => null,
    ];
    $totalStok = (int) $produk->varians->sum('stok');
@endphp
<x-layouts.store :title="$produk->nama_produk" :description="$produk->deskripsi">
    <div class="mx-auto max-w-[1440px] px-6 pb-4 pt-6 lg:px-16"
         x-data="productPage({
            images: @js($images),
            variants: @js($variants),
            storeName: @js($store->store_name),
            productName: @js($produk->nama_produk),
            waBase: @js($waBase),
         })"
         @keydown.escape.window="video = false">

        <x-store.breadcrumb :items="$crumbs" />

        <div class="mt-6 grid gap-10 lg:grid-cols-[690px_1fr] lg:gap-[68px]">
            {{-- Galeri --}}
            <div>
                <div class="aspect-[690/610] overflow-hidden bg-surface">
                    <img :src="images[active]" src="{{ $images[0] }}" alt="{{ $produk->nama_produk }}" class="h-full w-full object-cover">
                </div>

                @if ($images->count() > 1 || $videoUrl)
                    <div class="mt-5 flex flex-wrap gap-4">
                        @foreach ($images as $i => $src)
                            <button type="button" @click="active = {{ $i }}"
                                    :class="active === {{ $i }} ? 'ring-2 ring-accent ring-offset-2 ring-offset-bg' : 'opacity-80 hover:opacity-100'"
                                    class="h-[100px] w-[100px] overflow-hidden bg-surface transition sm:h-[124px] sm:w-[142px]" aria-label="Foto {{ $i + 1 }}">
                                <img src="{{ $src }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            </button>
                        @endforeach

                        @if ($videoUrl)
                            <div class="flex flex-col gap-2">
                                <button type="button" @click="video = true"
                                        class="relative h-[100px] w-[150px] overflow-hidden bg-surface sm:h-[124px] sm:w-[192px]" aria-label="Putar video produk">
                                    <img src="{{ $images[1] ?? $images[0] }}" alt="" class="h-full w-full object-cover">
                                    <span class="absolute inset-0 flex items-center justify-center">
                                        <span class="flex h-14 w-16 items-center justify-center bg-bg text-ink"><x-store.icon name="play" class="h-6 w-6 fill-current" /></span>
                                    </span>
                                </button>
                                <span class="text-center text-xs text-ink/70">View product film</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Info produk --}}
            <div class="max-w-[510px]">
                <p class="text-xs uppercase tracking-wider text-accent">{{ $kategori->nama_kategori }}</p>
                <h1 class="mt-4 font-display text-4xl leading-tight text-ink lg:text-[44px]">{{ $produk->nama_produk }}</h1>
                <p class="mt-6 text-2xl font-medium text-ink">{{ \App\Support\Money::idr($produk->harga) }}</p>

                @if (filled($produk->deskripsi))
                    <p class="mt-6 text-[15px] leading-relaxed text-ink/70">{{ $produk->deskripsi }}</p>
                @endif

                <x-store.variant-options />
                <x-store.variant-status />
                <x-store.add-to-bag :price="\App\Support\Money::idr($produk->harga)" />

                @if ($waBase)
                    <x-store.button variant="secondary" class="mt-3 w-full" x-bind:href="waUrl" target="_blank" rel="noopener" href="{{ $waBase }}">
                        Ask on WhatsApp <x-store.icon name="arrow-up-right" />
                    </x-store.button>
                @endif

                @if ($totalStok <= 0)
                    <p class="mt-4 text-xs text-ink/70">Produk ini sedang habis. Hubungi kami untuk info restock.</p>
                @endif
            </div>
        </div>

        {{-- Detail & perawatan --}}
        @if (filled($produk->bahan) || filled($produk->perawatan) || filled($produk->size_guide))
            <section class="mt-20 grid gap-10 bg-surface p-8 lg:grid-cols-2 lg:gap-16 lg:p-10">
                <h2 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">Product details</h2>
                <div class="space-y-6 text-[15px] leading-relaxed text-ink">
                    @if (filled($produk->bahan))
                        <div>
                            <p class="text-xs uppercase tracking-wider text-accent">Materials</p>
                            <p class="mt-2">{!! nl2br(e($produk->bahan)) !!}</p>
                        </div>
                    @endif
                    @if (filled($produk->perawatan))
                        <div>
                            <p class="text-xs uppercase tracking-wider text-accent">Care</p>
                            <p class="mt-2">{!! nl2br(e($produk->perawatan)) !!}</p>
                        </div>
                    @endif
                    @if (filled($produk->size_guide))
                        <div>
                            <p class="text-xs uppercase tracking-wider text-accent">Size guide</p>
                            <p class="mt-2">{!! nl2br(e($produk->size_guide)) !!}</p>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Produk terkait --}}
        @if ($related->isNotEmpty())
            <section class="mt-20">
                <h2 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">Pairs beautifully with</h2>
                <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($related as $item)
                        <x-store.product-card :produk="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Modal video produk --}}
        @if ($videoUrl)
            <div x-show="video" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-ink/80 p-4" @click.self="video = false" role="dialog" aria-modal="true" aria-label="Video produk">
                <div class="relative w-full max-w-[900px] bg-bg p-4">
                    <button type="button" @click="video = false" class="absolute -top-10 right-0 text-white" aria-label="Tutup"><x-store.icon name="x" class="h-7 w-7" /></button>
                    <div class="aspect-video w-full bg-black">
                        <template x-if="video">
                            @if ($embed)
                                <iframe src="{{ $embed }}" class="h-full w-full" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen title="Video {{ $produk->nama_produk }}"></iframe>
                            @elseif ($videoFile)
                                <video src="{{ $videoFile }}" class="h-full w-full" controls autoplay playsinline></video>
                            @else
                                <div class="flex h-full items-center justify-center"><a href="{{ $videoUrl }}" target="_blank" rel="noopener" class="text-white underline">Buka video</a></div>
                            @endif
                        </template>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.store>
