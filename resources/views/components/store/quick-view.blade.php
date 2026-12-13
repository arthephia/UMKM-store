{{-- Modal Quick View: satu instance per halaman, dibuka dari tombol pada kartu produk (event `quick-view`). --}}
<div x-data="quickView({ storeName: @js($store->store_name), waBase: @js($store->whatsappDigits() ? 'https://wa.me/'.$store->whatsappDigits().'?text=' : null) })"
     @quick-view.window="show($event.detail)" @keydown.escape.window="open && close()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-ink/70 sm:items-center sm:p-6"
         role="dialog" aria-modal="true" aria-label="Quick View" @click.self="close()">
        <div class="relative max-h-[92vh] w-full max-w-[860px] overflow-y-auto bg-bg" x-show="open" x-transition>
            <button type="button" @click="close()" class="absolute right-4 top-4 z-10 bg-bg p-1" aria-label="Tutup"><x-store.icon name="x" class="h-6 w-6" /></button>

            <template x-if="product">
                <div class="grid sm:grid-cols-2">
                    <div class="aspect-[4/3] bg-surface sm:aspect-auto sm:min-h-[480px]">
                        <img :src="product.image" :alt="product.name" class="h-full w-full object-cover">
                    </div>

                    <div class="p-6 sm:p-8">
                        <p class="text-xs uppercase tracking-wider text-accent" x-text="product.category"></p>
                        <h2 class="mt-3 font-display text-3xl leading-tight text-ink" x-text="product.name"></h2>
                        <p class="mt-3 text-xl font-medium text-ink" x-text="product.price"></p>
                        <p class="mt-4 text-sm leading-relaxed text-ink/70" x-text="product.excerpt"></p>

                        <x-store.variant-options />
                        <x-store.variant-status />
                        <x-store.add-to-bag price-expr="product.price" />

                        <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
                            <a :href="product.url" class="inline-flex items-center gap-1 font-medium text-ink underline underline-offset-4">View full details <x-store.icon name="arrow-right" class="h-4 w-4" /></a>
                            <a x-show="waUrl" :href="waUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-ink underline underline-offset-4">Ask on WhatsApp <x-store.icon name="arrow-up-right" class="h-4 w-4" /></a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
