<x-layouts.store :title="'Order '.$order->order_code">
    @php
        $whatsappUrl = $store->whatsappUrl("Hello {$store->store_name}, I need help with order {$order->order_code}.");
    @endphp

    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-16 lg:py-14">
        <div class="grid gap-8 lg:grid-cols-[250px_minmax(0,1fr)]">
            <x-account.sidebar active="orders" />

            <section class="min-w-0">
                <a href="{{ route('orders.index') }}" class="text-sm text-ink/60 underline underline-offset-4">Back to my orders</a>
                <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs uppercase tracking-[0.16em] text-accent">Order details</p>
                        <h1 class="mt-2 font-display text-4xl text-ink">{{ $order->order_code }}</h1>
                        <p class="mt-2 text-sm text-ink/60">Placed {{ $order->created_at->format('M j, Y · H:i') }}</p>
                    </div>
                    <span @class([
                        'border px-3 py-1.5 text-sm',
                        'border-accent/30 text-accent' => $order->statusTone() === 'good',
                        'border-red-700/25 text-red-700' => $order->statusTone() === 'bad',
                        'border-ink/15 text-ink/60' => $order->statusTone() === 'muted',
                    ])>{{ $order->statusLabel() }}</span>
                </div>

                <section class="mt-7 border border-ink/15 bg-white p-5 sm:p-6">
                    <h2 class="font-display text-2xl">Delivery progress</h2>
                    <div class="mt-6">
                        <x-account.order-tracking :order="$order" />
                    </div>
                </section>

                <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(280px,1fr)]">
                    <section class="border border-ink/15 bg-white">
                        <div class="border-b border-ink/10 px-5 py-4">
                            <h2 class="font-display text-2xl">Items</h2>
                        </div>
                        <ul class="divide-y divide-ink/10 px-5">
                            @foreach ($order->items as $item)
                                <li class="flex items-center gap-4 py-4">
                                    <img src="{{ $item->gambar_url }}" alt="" class="h-16 w-16 shrink-0 object-cover">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium">{{ $item->nama_produk }}</p>
                                        <p class="mt-1 text-xs text-ink/55">
                                            {{ $item->sku }}
                                            @if ($item->ukuran || $item->warna)
                                                · {{ collect([$item->ukuran, $item->warna])->filter()->implode(' / ') }}
                                            @endif
                                            · Qty {{ $item->qty }}
                                        </p>
                                    </div>
                                    <p class="shrink-0 text-sm">{{ \App\Support\Money::idr($item->subtotal) }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="space-y-2 border-t border-ink/10 px-5 py-4 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-ink/60">Subtotal</dt><dd>{{ \App\Support\Money::idr($order->subtotal) }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-ink/60">Shipping</dt><dd>{{ \App\Support\Money::idr($order->ongkir) }}</dd></div>
                            <div class="flex justify-between gap-4 border-t border-ink/10 pt-3 font-medium"><dt>Total</dt><dd>{{ \App\Support\Money::idr($order->total) }}</dd></div>
                        </dl>
                    </section>

                    <div class="space-y-6">
                        <section class="border border-ink/15 bg-white p-5">
                            <h2 class="font-display text-2xl">Shipping details</h2>
                            <dl class="mt-4 space-y-4 text-sm">
                                <div>
                                    <dt class="text-xs text-ink/55">Recipient</dt>
                                    <dd class="mt-1">{{ $order->nama_penerima ?: $order->nama_pembeli }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-ink/55">Delivery address</dt>
                                    <dd class="mt-1">{{ $order->alamat }}, {{ $order->kota }}, {{ $order->provinsi }} {{ $order->kode_pos }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-ink/55">Courier</dt>
                                    <dd class="mt-1">{{ $order->kurir ?: 'Not assigned yet' }}@if ($order->layanan_kurir) · {{ $order->layanan_kurir }}@endif</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-ink/55">Tracking number</dt>
                                    <dd class="mt-1 font-medium">{{ $order->nomor_resi ?: 'Not available yet' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="border border-ink/15 bg-white p-5">
                            <h2 class="font-display text-2xl">Need help?</h2>
                            <p class="mt-2 text-sm text-ink/60">Contact us about this order and include the order number.</p>
                            @if ($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center justify-center gap-2 bg-accent px-4 py-3 text-sm font-medium text-white hover:bg-accent/90">
                                    Help with this order on WhatsApp
                                    <x-store.icon name="arrow-up-right" class="h-4 w-4" />
                                </a>
                            @else
                                <p class="mt-4 border border-ink/10 bg-surface px-4 py-3 text-sm text-ink/60">WhatsApp support is not configured.</p>
                            @endif
                        </section>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.store>
