<x-layouts.admin title="Detail pesanan">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Pesanan</p><h1 class="mt-2 font-display text-4xl">{{ $order->order_code }}</h1><p class="mt-2 text-sm text-ink/60">Dibuat {{ $order->created_at->format('d/m/Y, H:i') }}</p></div>
        <a href="{{ route('admin.orders.index') }}" class="text-sm underline underline-offset-4">Kembali ke pesanan</a>
    </div>

    <div class="mt-7 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <section class="border border-ink/10 bg-bg">
            <div class="border-b border-ink/10 px-5 py-4"><h2 class="font-display text-2xl">Barang dan pengepakan</h2></div>
            <ul class="divide-y divide-ink/10 px-5">
                @foreach ($order->items as $item)
                    <li class="flex flex-wrap items-center justify-between gap-4 py-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $item->gambar_url }}" alt="" class="h-14 w-14 object-cover">
                            <div><p class="font-medium">{{ $item->nama_produk }}</p><p class="mt-1 text-xs text-ink/55">{{ $item->sku }} · {{ collect([$item->ukuran, $item->warna])->filter()->implode(' / ') }} · Jumlah {{ $item->qty }}</p></div>
                        </div>
                        <form method="POST" action="{{ route('admin.orders.packing', [$order, $item]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="is_packed" value="{{ $item->is_packed ? 0 : 1 }}">
                            <button @disabled(! $order->isPaid() || in_array($order->status, ['shipped', 'completed', 'cancelled'], true)) class="border border-ink/20 px-3 py-2 text-xs hover:bg-surface disabled:opacity-40">
                                {{ $item->is_packed ? '✓ Sudah dikemas · batalkan' : 'Tandai sudah dikemas' }}
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div class="flex justify-between border-t border-ink/10 px-5 py-4 font-medium"><span>Total pesanan</span><span>{{ \App\Support\Money::idr($order->total) }}</span></div>
        </section>

        <div class="space-y-6">
            <section class="border border-ink/10 bg-bg p-5">
                <h2 class="font-display text-2xl">Pelanggan dan pengiriman</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-xs text-ink/55">Pelanggan</dt><dd class="mt-1">{{ $order->nama_pembeli }} · {{ $order->email }}</dd></div>
                    <div><dt class="text-xs text-ink/55">Penerima</dt><dd class="mt-1">{{ $order->nama_penerima ?: $order->nama_pembeli }} · {{ $order->phone_penerima ?: $order->phone }}</dd></div>
                    <div><dt class="text-xs text-ink/55">Alamat</dt><dd class="mt-1">{{ $order->alamat }}, {{ $order->kota }}, {{ $order->provinsi }} {{ $order->kode_pos }}</dd></div>
                    @if ($order->catatan)<div><dt class="text-xs text-ink/55">Catatan</dt><dd class="mt-1">{{ $order->catatan }}</dd></div>@endif
                    <div><dt class="text-xs text-ink/55">Pembayaran</dt><dd class="mt-1">{{ ['pending' => 'Menunggu pembayaran', 'paid' => 'Lunas', 'failed' => 'Gagal'][$order->payment_status] ?? ucfirst($order->payment_status) }} · {{ $order->payment_type ?: 'Belum ada metode pembayaran' }}</dd></div>
                </dl>
            </section>

            <section class="border border-ink/10 bg-bg p-5">
                <h2 class="font-display text-2xl">Perbarui pengiriman</h2>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-4 space-y-4">
                    @csrf @method('PATCH')
                    <label class="block text-sm">Status berikutnya
                        <select name="status" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            <option value="">Tetap {{ ['pending' => 'Menunggu', 'processing' => 'Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$order->status] ?? ucfirst($order->status) }}</option>
                            @foreach ($statuses as $status)<option value="{{ $status }}">{{ ['pending' => 'Menunggu', 'processing' => 'Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$status] ?? ucfirst($status) }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block text-sm">Kurir<input name="kurir" value="{{ old('kurir', $order->kurir) }}" class="mt-2 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                    <label class="block text-sm">Layanan<input name="layanan_kurir" value="{{ old('layanan_kurir', $order->layanan_kurir) }}" class="mt-2 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                    <label class="block text-sm">Nomor resi<input name="nomor_resi" value="{{ old('nomor_resi', $order->nomor_resi) }}" class="mt-2 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                    <button class="bg-accent px-5 py-3 text-sm text-white hover:bg-accent/90">Simpan perubahan pesanan</button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.admin>
