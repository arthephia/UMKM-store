@props(['produk'])
@php
    $total = (int) ($produk->total_stok ?? $produk->varians->sum('stok'));
    $warna = $produk->varians->pluck('warna')->filter()->unique()->values();
    $warnaText = $warna->take(2)->implode(', ').($warna->count() > 2 ? ' +'.($warna->count() - 2) : '');
    $meta = collect([$produk->kategori?->nama_kategori, $warnaText])->filter()->implode(' · ');
    $url = route('products.show', $produk);
@endphp
<div class="group">
    <div class="relative aspect-[310/270] overflow-hidden bg-surface">
        <a href="{{ $url }}" class="block h-full w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ $produk->nama_produk }}">
            <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_produk }}" loading="lazy"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        </a>
        @if ($total <= 0)
            <span class="pointer-events-none absolute left-3 top-3 bg-bg px-2 py-1 text-xs text-ink">Sold out</span>
        @endif

        {{-- Quick View: selalu terlihat di layar sentuh, muncul saat hover/fokus di desktop --}}
        <button type="button" @click="$dispatch('quick-view', {{ \Illuminate\Support\Js::from($produk->quickViewPayload()) }})"
                class="absolute inset-x-3 bottom-3 h-10 bg-bg/95 text-xs font-medium text-ink transition hover:bg-bg focus:opacity-100 lg:translate-y-1 lg:opacity-0 lg:group-hover:translate-y-0 lg:group-hover:opacity-100">
            Quick View
        </button>
    </div>

    <a href="{{ $url }}" class="mt-4 block focus:outline-none focus-visible:underline">
        <span class="flex items-start justify-between gap-4 text-sm font-medium text-ink">
            <span>{{ $produk->nama_produk }}</span>
            <span class="shrink-0">{{ \App\Support\Money::idr($produk->harga) }}</span>
        </span>
        @if ($meta !== '')
            <span class="mt-1 block text-xs text-ink/70">{{ $meta }}</span>
        @endif
    </a>
</div>
