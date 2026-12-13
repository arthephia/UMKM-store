<h1>{{ $order->isPaid() ? 'Payment confirmed' : 'Payment not completed' }}</h1>
<p>Hi {{ $order->nama_pembeli }},</p>
<p>The payment status for order <strong>{{ $order->order_code }}</strong> is {{ $order->payment_status }}.</p>
<p>Total: {{ \App\Support\Money::idr($order->total) }}</p>
@if ($order->isPaid())
    <p>We will start preparing your order.</p>
@else
    <p>The order was cancelled and its reserved stock has been released. You can place a new order in our shop.</p>
@endif
