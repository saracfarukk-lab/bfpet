<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Fatura {{ $order->number }}</title>
    <style>
        body { font-family: Georgia, serif; color: #111; margin: 40px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { border-bottom: 1px solid #ddd; padding: 8px 4px; text-align: left; font-size: 14px; }
        th { font-size: 12px; text-transform: uppercase; color: #555; }
        .muted { color: #555; font-size: 13px; }
        .totals { margin-top: 16px; text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <p class="no-print"><button type="button" onclick="window.print()">Yazdır</button></p>
    <h1>{{ config('kosar.site.organization_name') }} — Sipariş {{ $order->number }}</h1>
    <p class="muted">{{ $order->placed_at?->format('d.m.Y H:i') }} · {{ $order->status->label() }}</p>

    <p>
        {{ $order->customerName() }}<br>
        {{ $order->billing_address['address_line_1'] ?? '' }}<br>
        {{ $order->billing_address['district'] ?? '' }} {{ $order->billing_address['city'] ?? '' }}<br>
        {{ $order->billing_address['phone'] ?? '' }} · {{ $order->billing_address['email'] ?? '' }}
    </p>

    @if ($order->is_corporate)
        <p>
            <strong>Kurumsal fatura</strong><br>
            {{ $order->company_title }}<br>
            {{ $order->tax_office }} · {{ $order->tax_number }}<br>
            {{ $order->invoice_address }}
        </p>
    @endif

    <table>
        <thead>
            <tr><th>Ürün</th><th>Adet</th><th>Birim</th><th>Toplam</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ \App\Support\Storefront\Money::format($item->unit_price) }}</td>
                    <td>{{ \App\Support\Storefront\Money::format($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="totals">
        Ara toplam: {{ \App\Support\Storefront\Money::format($order->items_subtotal) }}<br>
        Kargo: {{ $order->is_free_shipping ? 'Ücretsiz' : \App\Support\Storefront\Money::format($order->shipping_total) }}<br>
        <strong>Toplam: {{ \App\Support\Storefront\Money::format($order->grand_total) }}</strong>
    </p>
</body>
</html>
