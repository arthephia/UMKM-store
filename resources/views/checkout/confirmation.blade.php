<x-layouts.store title="Order confirmed">
    <div class="mx-auto flex min-h-[600px] max-w-[1440px] flex-col items-center justify-center px-6 py-16 text-center lg:px-16">
        <p class="text-xs uppercase tracking-[0.18em] text-accent">Order confirmed</p>
        <h1 class="mt-4 max-w-3xl font-display text-5xl leading-tight text-ink sm:text-6xl">Good things are on their way.</h1>
        <p class="mt-4 max-w-xl text-sm leading-6 text-ink/65">
            Order <span class="font-medium text-ink">{{ $order->order_code }}</span> has been created.
            @if ($order->isPaid())
                Your payment is confirmed and we'll start preparing it.
            @else
                Complete your payment to start preparing your order.
            @endif
        </p>

        <div class="mt-8 w-full max-w-lg border border-ink/15 bg-surface p-5 text-left sm:p-7">
            <div class="flex justify-between gap-4 text-sm">
                <span class="text-ink/60">{{ $order->items->sum('qty') }} items</span>
                <span class="font-medium">{{ \App\Support\Money::idr($order->total) }}</span>
            </div>
            <div class="mt-4 flex justify-between gap-4 border-t border-ink/15 pt-4 text-sm">
                <span class="text-ink/60">Payment status</span>
                <span class="font-medium">{{ $order->statusLabel() }}</span>
            </div>
            <div class="mt-4 flex justify-between gap-4 text-sm">
                <span class="text-ink/60">Delivery to</span>
                <span class="text-right">{{ $order->nama_penerima }}, {{ $order->kota }}</span>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @if (! $order->isPaid() && $order->payment_status === \App\Models\Order::PAYMENT_PENDING && $order->snap_redirect_url)
                <a href="{{ $order->snap_redirect_url }}" class="inline-flex items-center justify-center bg-accent px-6 py-3.5 text-sm font-medium text-white hover:bg-accent/90">Continue to payment</a>
            @endif
            <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center justify-center border border-ink/20 px-6 py-3.5 text-sm font-medium hover:bg-surface">Track your order</a>
            <a href="{{ route('shop.index') }}" class="inline-flex items-center justify-center border border-ink/20 px-6 py-3.5 text-sm font-medium hover:bg-surface">Continue shopping</a>
        </div>
    </div>
</x-layouts.store>
