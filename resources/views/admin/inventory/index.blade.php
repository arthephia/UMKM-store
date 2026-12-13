<x-layouts.admin title="Stok">
    <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Kontrol stok</p><h1 class="mt-2 font-display text-4xl">Inventaris</h1><p class="mt-2 text-sm text-ink/60">Catat setiap perubahan stok manual agar riwayatnya tersimpan.</p></div>

    <section class="mt-6 border border-ink/10 bg-bg p-5 sm:p-7">
        <h2 class="font-display text-2xl">Catat perubahan stok</h2>
        <form method="POST" action="{{ route('admin.inventory.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            @csrf
            <label class="text-xs text-ink/60 xl:col-span-2">Varian produk
                <select name="variant_id" required class="mt-1 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                    <option value="">Pilih varian</option>
                    @foreach ($selectVariants as $variant)<option value="{{ $variant->id }}">{{ $variant->produk->nama_produk }} · {{ $variant->label }} · {{ $variant->sku }} (stok {{ $variant->stok }})</option>@endforeach
                </select>
            </label>
            <label class="text-xs text-ink/60">Jenis perubahan
                <select name="direction" required class="mt-1 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"><option value="in">Stok masuk</option><option value="out">Stok keluar</option></select>
            </label>
            <label class="text-xs text-ink/60">Jumlah<input type="number" name="quantity" min="1" max="100000" required class="mt-1 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"></label>
            <label class="text-xs text-ink/60">Tanggal<input type="date" name="tanggal" value="{{ today()->toDateString() }}" required class="mt-1 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"></label>
            <label class="text-xs text-ink/60 sm:col-span-2 xl:col-span-4">Catatan<input name="catatan" maxlength="255" class="mt-1 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"></label>
            <button class="self-end bg-accent px-5 py-3 text-sm text-white hover:bg-accent/90">Simpan perubahan stok</button>
        </form>
    </section>

    <section class="mt-8">
        <div class="flex items-end justify-between"><div><p class="text-xs uppercase tracking-wider text-ink/55">Stok saat ini</p><h2 class="mt-1 font-display text-2xl">Stok per varian</h2></div></div>
        <div class="mt-4 overflow-x-auto border border-ink/10 bg-bg">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="bg-surface/70 text-xs uppercase tracking-wider text-ink/55"><tr><th class="px-5 py-4">Produk</th><th class="px-5 py-4">Varian</th><th class="px-5 py-4">SKU</th><th class="px-5 py-4">Jumlah</th><th class="px-5 py-4">Kondisi</th></tr></thead>
                <tbody>
                    @forelse ($variants as $variant)
                        <tr class="border-t border-ink/10"><td class="px-5 py-3">{{ $variant->produk->nama_produk }}</td><td class="px-5 py-3">{{ $variant->label }}</td><td class="px-5 py-3">{{ $variant->sku }}</td><td class="px-5 py-3">{{ $variant->stok }}</td><td class="px-5 py-3"><span class="text-xs {{ $variant->stok <= 0 ? 'text-red-700' : ($variant->stok <= $variant->alert_at ? 'text-amber-700' : 'text-accent') }}">{{ $variant->stok <= 0 ? 'Habis' : ($variant->stok <= $variant->alert_at ? 'Menipis' : 'Tersedia') }}</span></td></tr>
                    @empty
                        <tr><td class="px-5 py-10 text-center text-ink/55" colspan="5">Belum ada varian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $variants->links() }}</div>
    </section>

    <section class="mt-8">
        <p class="text-xs uppercase tracking-wider text-ink/55">Riwayat audit</p><h2 class="mt-1 font-display text-2xl">Perubahan terbaru</h2>
        <div class="mt-4 overflow-x-auto border border-ink/10 bg-bg">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-surface/70 text-xs uppercase tracking-wider text-ink/55"><tr><th class="px-5 py-4">Tanggal</th><th class="px-5 py-4">Produk / SKU</th><th class="px-5 py-4">Jenis</th><th class="px-5 py-4">Jumlah</th><th class="px-5 py-4">Oleh</th><th class="px-5 py-4">Catatan</th></tr></thead>
                <tbody>
                    @forelse ($moves as $row)
                        @php($move = $row['move'])
                        <tr class="border-t border-ink/10"><td class="px-5 py-3">{{ $move->tanggal->format('d/m/Y') }}</td><td class="px-5 py-3">{{ $move->varian?->produk?->nama_produk ?? 'Produk dihapus' }}<span class="mt-1 block text-xs text-ink/50">{{ $move->varian?->sku ?? '—' }}</span></td><td class="px-5 py-3">{{ $row['type'] === 'in' ? 'Stok masuk' : 'Stok keluar' }}</td><td class="px-5 py-3">{{ $move->jumlah }}</td><td class="px-5 py-3">{{ $move->user?->name ?? 'Sistem' }}</td><td class="px-5 py-3">{{ $move->catatan ?: '—' }}</td></tr>
                    @empty
                        <tr><td class="px-5 py-10 text-center text-ink/55" colspan="6">Belum ada perubahan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.admin>
