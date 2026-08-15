<p>Yeni sipariş <strong>#{{ $order->number }}</strong></p>
<p>Müşteri: {{ $order->customerName() }}</p>
<p>Telefon: {{ $order->billing_address['phone'] ?? '—' }}</p>
<p>Tutar: {{ \App\Support\Storefront\Money::format($order->grand_total) }}</p>
<p>Ödeme: {{ $order->payment_method_title }}</p>
<p>Durum: {{ $order->status->label() }}</p>
@if ($order->is_corporate)
    <p>Kurumsal: {{ $order->company_title }} · {{ $order->tax_office }} · {{ $order->tax_number }}</p>
@endif
<ul>
    @foreach ($order->items as $item)
        <li>{{ $item->name }} × {{ $item->quantity }}</li>
    @endforeach
</ul>
