<x-layouts.admin title="Pesanan">
    <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Pemenuhan pesanan</p><h1 class="mt-2 font-display text-4xl">Pesanan</h1></div>
    <form method="GET" class="mt-6 grid max-w-3xl gap-3 sm:grid-cols-[1fr_200px_auto]">
        <input name="q" value="{{ $search }}" placeholder="Kode pesanan, pelanggan, atau email" class="h-11 border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        <select name="status" class="h-11 border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            <option value="">Semua status</option>
            @foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>@endforeach
        </select>
        <button class="border border-ink/20 px-5 text-sm hover:bg-surface">Terapkan</button>
    </form>
    <div class="mt-6 overflow-x-auto border border-ink/10 bg-bg">
        <table class="w-full min-w-[780px] text-left text-sm">
            <thead class="bg-surface/70 text-xs uppercase tracking-wider text-ink/55">
                <tr><th class="px-5 py-4">Pesanan</th><th class="px-5 py-4">Pelanggan</th><th class="px-5 py-4">Tanggal</th><th class="px-5 py-4">Pembayaran</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Total</th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-t border-ink/10">
                        <td class="px-5 py-4"><a class="font-medium underline underline-offset-4" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a></td>
                        <td class="px-5 py-4">{{ $order->nama_pembeli }}<span class="mt-1 block text-xs text-ink/50">{{ $order->email }}</span></td>
                        <td class="px-5 py-4">{{ $order->created_at->format('d/m/Y') }}</td>
                        <td class="px-5 py-4">{{ ['pending' => 'Menunggu pembayaran', 'paid' => 'Lunas', 'failed' => 'Gagal'][$order->payment_status] ?? ucfirst($order->payment_status) }}</td>
                        <td class="px-5 py-4"><span class="border border-ink/15 px-2 py-1 text-xs">{{ ['pending' => 'Menunggu', 'processing' => 'Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$order->status] ?? ucfirst($order->status) }}</span></td>
                        <td class="px-5 py-4">{{ \App\Support\Money::idr($order->total) }}</td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-12 text-center text-ink/55" colspan="6">Pesanan tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $orders->links() }}</div>
</x-layouts.admin>
