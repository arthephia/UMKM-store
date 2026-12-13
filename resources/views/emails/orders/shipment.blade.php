<h1>Your order is on its way</h1>
<p>Hi {{ $order->nama_pembeli }},</p>
<p>Order <strong>{{ $order->order_code }}</strong> has shipped.</p>
<p>Courier: {{ $order->kurir }}@if ($order->layanan_kurir) · {{ $order->layanan_kurir }}@endif</p>
<p>Tracking number: <strong>{{ $order->nomor_resi }}</strong></p>
