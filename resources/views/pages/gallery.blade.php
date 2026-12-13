<x-layouts.store title="Gallery" description="Galeri foto produk dan dokumentasi {{ $store->store_name }}">
    <div class="mx-auto max-w-[1440px] px-6 pb-4 pt-7 lg:px-16"
         x-data="{
            items: @js($galleries->map(fn ($g) => ['src' => $g->url, 'title' => $g->title, 'desc' => $g->description])->values()),
            open: null,
            show(i) { this.open = i; },
            close() { this.open = null; },
            step(d) { if (this.open !== null) this.open = (this.open + d + this.items.length) % this.items.length; }
         }"
         @keydown.escape.window="close()" @keydown.arrow-right.window="step(1)" @keydown.arrow-left.window="step(-1)">

        <x-store.breadcrumb :items="['Home' => route('home'), 'Gallery' => null]" />

        <h1 class="mt-8 font-display text-4xl leading-tight text-ink lg:mt-10 lg:text-[44px]">Gallery</h1>
        <p class="mt-2 text-[15px] text-ink/70">Produk, proses, dan cerita di balik {{ $store->store_name }}.</p>

        @if ($galleries->isEmpty())
            <div class="mt-12 bg-surface p-12 text-center text-sm text-ink/70">Galeri belum tersedia.</div>
        @else
            <div class="mt-10 columns-1 gap-6 sm:columns-2 lg:columns-3">
                @foreach ($galleries as $i => $g)
                    <figure class="mb-6 break-inside-avoid">
                        <button type="button" @click="show({{ $i }})" class="group block w-full overflow-hidden bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-accent" aria-label="Perbesar: {{ $g->title }}">
                            <img src="{{ $g->url }}" alt="{{ $g->title }}" loading="lazy" class="w-full object-cover transition duration-500 group-hover:scale-[1.03]">
                        </button>
                        <figcaption class="mt-3">
                            <p class="text-sm font-medium text-ink">{{ $g->title }}</p>
                            @if (filled($g->description))
                                <p class="mt-0.5 text-xs text-ink/70">{{ $g->description }}</p>
                            @endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>

            {{-- Lightbox --}}
            <div x-show="open !== null" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-ink/90 p-4" role="dialog" aria-modal="true" @click.self="close()">
                <button type="button" @click="close()" class="absolute right-5 top-5 text-white" aria-label="Tutup"><x-store.icon name="x" class="h-8 w-8" /></button>
                <button type="button" @click="step(-1)" class="absolute left-3 text-white sm:left-6" aria-label="Sebelumnya"><x-store.icon name="chevron-left" class="h-9 w-9" /></button>
                <button type="button" @click="step(1)" class="absolute right-3 text-white sm:right-6" aria-label="Berikutnya"><x-store.icon name="chevron-right" class="h-9 w-9" /></button>
                <figure class="max-h-full max-w-5xl" x-show="open !== null">
                    <img :src="open !== null ? items[open].src : ''" :alt="open !== null ? items[open].title : ''" class="max-h-[78vh] w-auto max-w-full object-contain">
                    <figcaption class="mt-3 text-center text-sm text-white">
                        <span x-text="open !== null ? items[open].title : ''"></span>
                        <span class="block text-xs text-white/70" x-text="open !== null ? (items[open].desc || '') : ''"></span>
                    </figcaption>
                </figure>
            </div>
        @endif
    </div>
</x-layouts.store>
