<x-layouts.store title="Your bag">
    <div class="mx-auto max-w-[1440px] px-6 pb-4 pt-7 lg:px-16">
        @if ($items->isEmpty())
            <div class="min-h-[610px] pt-10 lg:pt-14">
                <h1 class="font-display text-[40px] leading-tight text-ink lg:text-[44px]">Your bag is empty.</h1>
                <p class="mt-2 text-sm text-ink/70">Good things are waiting. Add something you'll love to your bag.</p>
                <x-store.button class="mt-8" variant="secondary" :href="route('shop.index')">Continue shopping <x-store.icon name="arrow-right" /></x-store.button>
            </div>
        @else
            <div class="mt-12 grid gap-12 lg:grid-cols-[1fr_432px] lg:gap-16">
                <ul>
                    @foreach ($items as $item)
                        @php $produk = $item->varian->produk; @endphp
                        <li class="flex gap-5 border-b border-ink/15 py-6 first:pt-0 sm:gap-7">
                            <a href="{{ route('products.show', $produk) }}" class="block h-28 w-28 shrink-0 overflow-hidden bg-surface sm:h-[172px] sm:w-[172px]">
                                <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_produk }}" class="h-full w-full object-cover">
                            </a>
                            <div class="flex min-w-0 flex-1 flex-col justify-between">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <a href="{{ route('products.show', $produk) }}" class="text-lg font-medium text-ink hover:underline sm:text-2xl">{{ $produk->nama_produk }}</a>
                                        <p class="mt-2 text-xs text-ink/70">{{ $item->varian->label }} · SKU {{ $item->varian->sku }}</p>
                                    </div>
                                    <p class="shrink-0 text-sm font-medium text-ink">{{ \App\Support\Money::idr($produk->harga * $item->qty) }}</p>
                                </div>
                                <div class="mt-4">
                                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                                        <div class="inline-flex items-center border border-ink/15" role="group" aria-label="Jumlah {{ $produk->nama_produk }}">
                                            <form method="POST" action="{{ route('bag.items.update', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty - 1 }}">
                                                <button type="submit" class="flex h-9 w-9 items-center justify-center hover:bg-surface" aria-label="Kurangi jumlah"><x-store.icon name="minus" /></button>
                                            </form>
                                            <span class="w-10 text-center text-sm font-medium text-ink" aria-live="polite">{{ $item->qty }}</span>
                                            <form method="POST" action="{{ route('bag.items.update', $item) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty + 1 }}">
                                                <button type="submit" @disabled($item->qty >= $item->varian->stok) class="flex h-9 w-9 items-center justify-center hover:bg-surface disabled:cursor-not-allowed disabled:opacity-40" aria-label="Tambah jumlah"><x-store.icon name="plus" /></button>
                                            </form>
                                        </div>
                                        <form method="POST" action="{{ route('bag.items.destroy', $item) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-ink/70 underline underline-offset-4 hover:text-ink">Remove</button>
                                        </form>
                                    </div>
                                    @if ($item->varian->stok <= 0)
                                        <p class="mt-2 text-xs text-red-700">Stok varian ini habis. Hapus dari tas untuk melanjutkan.</p>
                                    @elseif ($item->qty > $item->varian->stok)
                                        <p class="mt-2 text-xs text-red-700">Stok tersisa {{ $item->varian->stok }} pcs. Kurangi jumlah agar sesuai.</p>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <aside class="h-fit bg-surface p-7" aria-label="Order summary">
                    <h2 class="text-2xl font-medium text-ink">Order summary</h2>
                    <form method="GET" action="{{ route('bag.index') }}" class="mt-6">
                        <label for="shipping-province" class="block text-sm text-ink/70">Estimate shipping by province</label>
                        <select id="shipping-province" name="province" onchange="this.form.submit()" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            <option value="">Choose a province</option>
                            @foreach ($shippingProvinces as $province)
                                <option value="{{ $province }}" @selected($shippingProvince === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="mt-2 text-xs underline">Update estimate</button></noscript>
                    </form>
                    <dl class="mt-8 space-y-4 text-[15px]">
                        <div class="flex justify-between"><dt class="text-ink/70">Subtotal</dt><dd class="text-ink">{{ \App\Support\Money::idr($subtotal) }}</dd></div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink/70">Estimated shipping</dt>
                            <dd class="text-right text-ink">
                                @if ($shippingEstimate)
                                    {{ \App\Support\Money::idr($shippingEstimate['amount']) }}
                                @else
                                    Choose a province
                                @endif
                            </dd>
                        </div>
                    </dl>
                    @if ($shippingEstimate)
                        <p class="mt-2 text-right text-xs text-ink/60">
                            Lowest option: {{ $shippingEstimate['carrier'] }} {{ $shippingEstimate['service'] }}
                            @if ($shippingEstimate['estimate']) · {{ $shippingEstimate['estimate'] }} @endif
                        </p>
                    @elseif ($shippingProvince !== '')
                        <p class="mt-2 text-right text-xs text-ink/60">No active shipping rates for this province.</p>
                    @endif
                    <hr class="my-6 border-ink/15">
                    <div class="flex items-baseline justify-between">
                        <span class="text-2xl font-medium text-ink">Estimated total</span>
                        <span class="text-2xl font-medium text-ink">{{ \App\Support\Money::idr($subtotal + ($shippingEstimate['amount'] ?? 0)) }}</span>
                    </div>
                    <p class="mt-3 text-xs text-ink/70">Final shipping and stock are confirmed at checkout.</p>
                </aside>
            </div>

            @php
                $lines = $items->map(fn ($i) => '- '.$i->varian->produk->nama_produk.' ('.$i->varian->label.', SKU '.$i->varian->sku.') x'.$i->qty)->implode("\n");
                $wa = $store->whatsappUrl("Halo {$store->store_name}, saya ingin bertanya tentang pesanan berikut:\n".$lines);
            @endphp
            <div class="mt-10 flex flex-wrap gap-3">
                <x-store.button variant="secondary" :href="route('shop.index')">Continue shopping <x-store.icon name="arrow-right" /></x-store.button>
                @auth
                    <x-store.button :href="route('checkout.index')">Continue to checkout <x-store.icon name="arrow-right" /></x-store.button>
                @else
                    <x-store.button :href="route('login')">Log in to checkout <x-store.icon name="arrow-right" /></x-store.button>
                @endauth
                @if ($wa)
                    <x-store.button variant="secondary" :href="$wa" target="_blank" rel="noopener">Ask about my bag on WhatsApp <x-store.icon name="arrow-up-right" /></x-store.button>
                @endif
            </div>
        @endif
    </div>
</x-layouts.store>
