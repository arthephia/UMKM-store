<x-layouts.admin title="Produk">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Katalog</p><h1 class="mt-2 font-display text-4xl">Produk</h1></div>
        <a href="{{ route('admin.products.create') }}" class="bg-accent px-5 py-3 text-sm text-white hover:bg-accent/90">＋ Produk baru</a>
    </div>
    <form method="GET" class="mt-6 flex max-w-xl gap-2">
        <input name="q" value="{{ $search }}" placeholder="Cari nama atau SKU" class="h-11 min-w-0 flex-1 border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        <button class="border border-ink/20 px-4 text-sm hover:bg-surface">Cari</button>
    </form>

    <div class="mt-6 overflow-x-auto border border-ink/10 bg-bg">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-surface/70 text-xs uppercase tracking-wider text-ink/55">
                <tr><th class="px-5 py-4">Produk</th><th class="px-5 py-4">Kategori</th><th class="px-5 py-4">Harga</th><th class="px-5 py-4">Stok</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Tindakan</th></tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr class="border-t border-ink/10">
                        <td class="px-5 py-4"><div class="flex items-center gap-3">
                            <img src="{{ $product->gambar_url }}" alt="" class="h-12 w-12 object-cover">
                            <div><p class="font-medium">{{ $product->nama_produk }}</p><p class="mt-1 text-xs text-ink/50">{{ $product->slug }}</p></div>
                        </div></td>
                        <td class="px-5 py-4">{{ $product->kategori->nama_kategori }}</td>
                        <td class="px-5 py-4">{{ \App\Support\Money::idr($product->harga) }}</td>
                        <td class="px-5 py-4">{{ $product->total_stok ?? 0 }}</td>
                        <td class="px-5 py-4"><span class="border border-ink/15 px-2 py-1 text-xs">{{ ucfirst($product->status) }}{{ $product->is_featured ? ' · Unggulan' : '' }}</span></td>
                        <td class="px-5 py-4"><div class="flex items-center gap-3">
                            <a class="underline underline-offset-4" href="{{ route('admin.products.edit', $product) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Arsipkan produk ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-700 underline underline-offset-4">Arsipkan</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-12 text-center text-ink/55" colspan="6">Produk tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $products->links() }}</div>
</x-layouts.admin>
