<x-layouts.admin title="Dasbor">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs uppercase tracking-[0.16em] text-accent">Ringkasan</p>
            <h1 class="mt-2 font-display text-4xl text-ink sm:text-5xl">Selamat datang, {{ auth()->user()->name }}.</h1>
            <p class="mt-2 text-sm text-ink/60">Ringkasan kondisi toko hari ini.</p>
        </div>
        <a href="{{ route('home') }}" class="border border-ink/20 bg-bg px-4 py-2.5 text-sm hover:bg-surface">Lihat toko ↗</a>
    </div>

    <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan toko">
        @foreach ([
            ['Penjualan hari ini', \App\Support\Money::idr($salesToday), 'Pesanan sudah dibayar'],
            ['Total penjualan', \App\Support\Money::idr($salesAllTime), 'Pesanan sudah dibayar'],
            ['Pesanan hari ini', $ordersToday, $pendingOrders.' perlu ditindaklanjuti'],
            ['Produk aktif', $activeProducts, $lowStock.' varian stok menipis'],
        ] as [$label, $value, $hint])
            <article class="border border-ink/10 bg-bg p-5 sm:p-6">
                <p class="text-xs uppercase tracking-wider text-ink/55">{{ $label }}</p>
                <p class="mt-4 font-display text-3xl text-ink">{{ $value }}</p>
                <p class="mt-2 text-xs text-ink/55">{{ $hint }}</p>
            </article>
        @endforeach
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <section class="border border-ink/10 bg-bg">
            <div class="flex items-center justify-between border-b border-ink/10 px-5 py-4">
                <div><p class="text-xs uppercase tracking-wider text-ink/55">Aktivitas terbaru</p><h2 class="mt-1 font-display text-2xl">Pesanan terbaru</h2></div>
                <a href="{{ route('admin.orders.index') }}" class="text-xs underline underline-offset-4">Semua pesanan</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="text-xs text-ink/55"><tr><th class="px-5 py-3 font-medium">Pesanan</th><th class="px-5 py-3 font-medium">Pelanggan</th><th class="px-5 py-3 font-medium">Pembayaran</th><th class="px-5 py-3 font-medium">Total</th></tr></thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr class="border-t border-ink/10">
                                <td class="px-5 py-3"><a class="underline underline-offset-4" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a></td>
                                <td class="px-5 py-3">{{ $order->nama_pembeli }}</td>
                                <td class="px-5 py-3">{{ ['pending' => 'Menunggu', 'paid' => 'Lunas', 'failed' => 'Gagal'][$order->payment_status] ?? ucfirst($order->payment_status) }}</td>
                                <td class="px-5 py-3">{{ \App\Support\Money::idr($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-8 text-center text-ink/55" colspan="4">Belum ada pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="border border-ink/10 bg-bg">
            <div class="flex items-center justify-between border-b border-ink/10 px-5 py-4">
                <div><p class="text-xs uppercase tracking-wider text-ink/55">Peringatan inventaris</p><h2 class="mt-1 font-display text-2xl">Stok menipis</h2></div>
                <a href="{{ route('admin.inventory.index') }}" class="text-xs underline underline-offset-4">Kelola stok</a>
            </div>
            <ul class="divide-y divide-ink/10 px-5">
                @forelse ($lowStockVariants as $variant)
                    <li class="flex items-center justify-between gap-4 py-4">
                        <div><p class="text-sm font-medium">{{ $variant->produk->nama_produk }}</p><p class="mt-1 text-xs text-ink/55">{{ $variant->sku }} · {{ $variant->label }}</p></div>
                        <span class="shrink-0 text-sm {{ $variant->stok === 0 ? 'text-red-700' : 'text-amber-700' }}">{{ $variant->stok }} tersisa</span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-ink/55">Stok semua varian mencukupi.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="mt-8">
        <p class="text-xs uppercase tracking-wider text-ink/55">Aksi cepat</p>
        <div class="mt-3 flex flex-wrap gap-3">
            <a class="border border-ink/20 bg-bg px-4 py-3 text-sm hover:bg-surface" href="{{ route('admin.products.create') }}">＋ Tambah produk</a>
            <a class="border border-ink/20 bg-bg px-4 py-3 text-sm hover:bg-surface" href="{{ route('admin.categories.index') }}">＋ Tambah kategori</a>
            <a class="border border-ink/20 bg-bg px-4 py-3 text-sm hover:bg-surface" href="{{ route('admin.inventory.index') }}">＋ Catat stok</a>
        </div>
    </section>
</x-layouts.admin>
