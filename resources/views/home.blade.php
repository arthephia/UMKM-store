@php
    $paragraphs = $store->storyParagraphs();
    $aboutText = $paragraphs[0] ?? $store->tagline;
@endphp
<x-layouts.store :title="$store->tagline" :description="$store->tagline">
    <div class="mx-auto max-w-[1440px] space-y-20 px-6 pb-4 pt-6 lg:space-y-24 lg:px-16">

        {{-- Hero --}}
        <section class="grid overflow-hidden bg-surface lg:min-h-[570px] lg:grid-cols-[5fr_7fr]">
            <div class="order-2 flex flex-col justify-between gap-10 p-8 lg:order-1 lg:p-10">
                <p class="text-xs uppercase tracking-wider text-accent">{{ $store->store_name }}</p>

                <div>
                    <h1 class="font-display text-4xl leading-[1.15] text-ink sm:text-5xl lg:text-[56px]">
                        {{ filled($store->hero_title) ? $store->hero_title : $store->tagline }}
                    </h1>
                    @if (filled($store->tagline) && filled($store->hero_title))
                        <p class="mt-6 max-w-md text-[15px] leading-relaxed text-ink/70">{{ $store->tagline }}</p>
                    @endif
                    <div class="mt-8 flex flex-wrap gap-3">
                        <x-store.button :href="route('shop.index')">
                            Explore the Collection <x-store.icon name="arrow-right" />
                        </x-store.button>
                        <x-store.button variant="secondary" :href="route('story')">Discover Our Story</x-store.button>
                    </div>
                </div>

                <p class="text-xs uppercase tracking-wider text-accent">{{ $kategoris->pluck('nama_kategori')->take(3)->implode(' / ') }}</p>
            </div>

            <div class="order-1 min-h-[280px] lg:order-2">
                <img src="{{ $store->heroSrc() }}" alt="{{ $store->store_name }}" class="h-full w-full object-cover">
            </div>
        </section>

        {{-- Three brand pillars --}}
        <section aria-label="Brand pillars" class="-mt-8 grid border-b border-ink/15 pb-6 md:grid-cols-3 md:gap-8 lg:-mt-10">
            @foreach ($store->pillars() as $pillar)
                <div class="py-3">
                    <p class="text-sm font-medium text-ink">{{ $pillar['title'] }}</p>
                    @if (filled($pillar['text'] ?? null))
                        <p class="mt-1 text-sm leading-relaxed text-ink/70">{{ $pillar['text'] }}</p>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- Categories --}}
        @if ($kategoris->isNotEmpty())
            <section>
                <h2 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">Good things, by category</h2>
                <p class="mt-2 text-[15px] text-ink/70">Find a place for something considered.</p>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                    @foreach ($kategoris as $i => $kategori)
                        <a href="{{ route('shop.index', ['kategori' => $kategori->slug]) }}"
                           class="group flex h-[100px] flex-col justify-between bg-surface p-5 transition-colors hover:bg-ink/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                            <span class="text-xs text-ink/70">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="flex items-center gap-3 text-2xl font-medium text-ink">
                                {{ $kategori->nama_kategori }}
                                <x-store.icon name="arrow-up-right" class="h-5 w-5 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Featured products --}}
        @if ($featured->isNotEmpty())
            <section>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">The Considered Collection</h2>
                    <x-store.button variant="secondary" :href="route('shop.index')">
                        View all products <x-store.icon name="arrow-right" />
                    </x-store.button>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($featured as $produk)
                        <x-store.product-card :produk="$produk" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- About --}}
        <section class="grid items-center gap-10 bg-surface p-8 lg:grid-cols-2 lg:gap-16 lg:p-14">
            <div>
                <p class="text-xs uppercase tracking-wider text-accent">{{ $store->store_name }}</p>
                <h2 class="mt-3 font-display text-4xl leading-tight text-ink lg:text-[44px]">A Little About Us</h2>
                <p class="mt-5 max-w-lg text-[15px] leading-relaxed text-ink/70">{{ \Illuminate\Support\Str::limit($aboutText, 360) }}</p>
                <x-store.button class="mt-8" variant="secondary" :href="route('story')">
                    Discover Our Story <x-store.icon name="arrow-right" />
                </x-store.button>
            </div>
            <img src="{{ $store->aboutSrc() }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover">
        </section>

        {{-- Testimonials --}}
        @if ($testimonials->isNotEmpty())
            <section x-data="{ i: 0, n: {{ $testimonials->count() }} }" class="mx-auto max-w-[1080px] text-center">
                <p class="text-xs uppercase tracking-wider text-accent">In Good Company</p>

                <div class="mt-6">
                    @foreach ($testimonials as $k => $t)
                        <figure x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif x-transition.opacity>
                            <blockquote class="font-display text-3xl leading-[1.3] text-ink lg:text-[44px]">“{{ $t->content }}”</blockquote>
                            <figcaption class="mt-6 flex items-center justify-center gap-3 text-xs text-ink/70">
                                <img src="{{ $t->photo_url }}" alt="" class="h-8 w-8 rounded-full object-cover">
                                {{ $t->customer_name }}
                            </figcaption>
                        </figure>
                    @endforeach
                </div>

                @if ($testimonials->count() > 1)
                    <div class="mt-8 flex items-center justify-center gap-4">
                        <button type="button" @click="i = (i - 1 + n) % n" class="flex h-10 w-10 items-center justify-center border border-ink/15 hover:bg-surface" aria-label="Testimoni sebelumnya">
                            <x-store.icon name="chevron-left" />
                        </button>
                        <span class="text-xs text-ink/70" x-text="(i + 1) + ' / ' + n"></span>
                        <button type="button" @click="i = (i + 1) % n" class="flex h-10 w-10 items-center justify-center border border-ink/15 hover:bg-surface" aria-label="Testimoni berikutnya">
                            <x-store.icon name="chevron-right" />
                        </button>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-layouts.store>
