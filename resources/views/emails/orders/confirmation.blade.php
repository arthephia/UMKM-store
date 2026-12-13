<h1>We received your order</h1>
<p>Hi {{ $order->nama_pembeli }},</p>
<p>Your order <strong>{{ $order->order_code }}</strong> has been created.</p>
<p>Total: {{ \App\Support\Money::idr($order->total) }}</p>
<p>Payment status: {{ $order->statusLabel() }}</p>
@if ($order->payment_status === \App\Models\Order::PAYMENT_PENDING && $order->snap_redirect_url)
    <p><a href="{{ $order->snap_redirect_url }}">Continue to payment</a></p>
@endif
