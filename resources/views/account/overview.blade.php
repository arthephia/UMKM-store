<x-layouts.store title="My account">
    <div class="mx-auto max-w-[1440px] px-6 py-12 lg:px-16">
        <div class="grid gap-8 lg:grid-cols-[250px_minmax(0,1fr)]">
            <x-account.sidebar active="dashboard" />

            <main class="min-w-0">
                <p class="text-xs uppercase tracking-[0.16em] text-accent">Your account</p>
                <h1 class="mt-2 font-display text-4xl text-ink">My account</h1>

                <dl class="mt-8 grid gap-4 sm:grid-cols-2">
                    <div class="border border-ink/15 bg-white p-6">
                        <dt class="text-sm text-ink/70">Orders placed</dt>
                        <dd class="mt-2 text-3xl font-medium">{{ $ordersPlaced }}</dd>
                    </div>
                    <div class="border border-ink/15 bg-white p-6">
                        <dt class="text-sm text-ink/70">On its way</dt>
                        <dd class="mt-2 text-3xl font-medium">{{ $onItsWay }}</dd>
                    </div>
                </dl>

                <section class="mt-10">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="font-display text-2xl">Recent orders</h2>
                            <p class="mt-1 text-sm text-ink/60">Your latest purchases at a glance.</p>
                        </div>
                        <a href="{{ route('orders.index') }}" class="text-sm underline underline-offset-4">View all orders</a>
                    </div>
                    @if ($recentOrders->isNotEmpty())
                        <ul class="mt-4 divide-y divide-ink/10 border border-ink/15 bg-white">
                            @foreach ($recentOrders as $order)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                                    <div>
                                        <a class="font-medium underline underline-offset-4" href="{{ route('orders.show', $order) }}">{{ $order->order_code }}</a>
                                        <p class="mt-1 text-xs text-ink/55">{{ $order->created_at->format('M j, Y') }} · {{ $order->statusLabel() }}</p>
                                    </div>
                                    <span class="text-sm">{{ \App\Support\Money::idr($order->total) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 border border-ink/15 bg-white px-5 py-8 text-sm text-ink/60">No orders yet.</p>
                    @endif
                </section>
            </main>
        </div>
    </div>
</x-layouts.store>
