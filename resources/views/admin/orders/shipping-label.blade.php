<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Kargo etiketi · {{ $order->number }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 24px; color: #111; }
        h1 { font-size: 1.25rem; margin: 0 0 8px; }
        .box { border: 2px solid #111; padding: 16px; max-width: 420px; }
        .muted { color: #555; font-size: 13px; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <button onclick="window.print()">Yazdır</button>
    <div class="box">
        <h1>{{ config('kosar.site.organization_name') }} · Kargo</h1>
        <p><strong>Sipariş:</strong> {{ $order->number }}</p>
        <p><strong>Alıcı:</strong> {{ $order->customerName() }}</p>
        @php $a = $order->shipping_address ?? $order->billing_address ?? []; @endphp
        <p>{{ $a['address_line_1'] ?? '' }} {{ $a['address_line_2'] ?? '' }}</p>
        <p>{{ $a['city'] ?? '' }} {{ $a['state'] ?? '' }} {{ $a['postcode'] ?? '' }}</p>
        <p>{{ $a['phone'] ?? '' }}</p>
        @if ($order->shipments->isNotEmpty())
            <p class="muted">
                {{ config('kosar.shipping.carriers.'.$order->shipments->last()->carrier, $order->shipments->last()->carrier) }}
                · {{ $order->shipments->last()->tracking_number }}
            </p>
        @endif
        <hr>
        <ul class="muted">
            @foreach ($order->items as $item)
                <li>{{ $item->name }} × {{ $item->quantity }}</li>
            @endforeach
        </ul>
    </div>
</body>
</html>
