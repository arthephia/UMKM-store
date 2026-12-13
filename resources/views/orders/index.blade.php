<x-layouts.store title="My orders">
    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-16 lg:py-14">
        <div class="grid gap-8 lg:grid-cols-[250px_minmax(0,1fr)]">
            <x-account.sidebar active="orders" />

            <section class="min-w-0">
                <p class="text-xs uppercase tracking-[0.16em] text-accent">Your account</p>
                <h1 class="mt-2 font-display text-4xl text-ink">My orders</h1>
                <p class="mt-2 text-sm text-ink/60">View your purchases and follow their delivery progress.</p>

                <div class="mt-8 space-y-5">
                    @forelse ($orders as $order)
                        <article class="border border-ink/15 bg-white p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs uppercase tracking-[0.12em] text-ink/55">Order</p>
                                    <a href="{{ route('orders.show', $order) }}" class="mt-1 inline-block font-medium underline underline-offset-4">{{ $order->order_code }}</a>
                                    <p class="mt-1 text-xs text-ink/55">Placed {{ $order->created_at->format('M j, Y') }}</p>
                                </div>
                                <span @class([
                                    'border px-2.5 py-1 text-xs',
                                    'border-accent/30 text-accent' => $order->statusTone() === 'good',
                                    'border-red-700/25 text-red-700' => $order->statusTone() === 'bad',
                                    'border-ink/15 text-ink/60' => $order->statusTone() === 'muted',
                                ])>{{ $order->statusLabel() }}</span>
                            </div>

                            <div class="mt-5 border-y border-ink/10 py-4">
                                <x-account.order-tracking :order="$order" />
                            </div>

                            <div class="flex flex-wrap items-end justify-between gap-4 pt-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">{{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }}</p>
                                    <p class="mt-1 text-sm text-ink/60">
                                        {{ $order->items->take(2)->pluck('nama_produk')->implode(', ') }}
                                        @if ($order->items_count > 2)
                                            and {{ $order->items_count - 2 }} more
                                        @endif
                                    </p>
                                    <p class="mt-2 text-sm font-medium">{{ \App\Support\Money::idr($order->total) }}</p>
                                </div>
                                <a href="{{ route('orders.show', $order) }}" class="border border-ink/20 px-4 py-2.5 text-sm font-medium hover:bg-surface">View order</a>
                            </div>
                        </article>
                    @empty
                        <div class="border border-ink/15 bg-white px-6 py-12 text-center">
                            <h2 class="font-display text-2xl">No orders yet</h2>
                            <p class="mt-2 text-sm text-ink/60">Your orders will appear here after checkout.</p>
                            <a href="{{ route('shop.index') }}" class="mt-5 inline-block bg-accent px-5 py-3 text-sm text-white hover:bg-accent/90">Explore the collection</a>
                        </div>
                    @endforelse
                </div>

                <div class="mt-6">{{ $orders->links() }}</div>
            </section>
        </div>
    </div>
</x-layouts.store>
