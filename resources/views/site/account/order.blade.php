@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Sipariş #{{ $order->number }}</h1>
        @include('site.account._nav')
        <p class="text-sm text-gray-500">{{ $order->status->label() }} · {{ $order->placed_at?->format('d.m.Y H:i') }}</p>
        <p class="mt-1 text-sm text-gray-500">{{ $order->payment_method_title }} · {{ $order->shipping_method_title }}</p>
        @include('site.partials.quick-order-errors')
        <form method="POST" action="{{ route('account.orders.reorder', $order->number) }}" class="mt-4">
            @csrf
            <button type="submit" class="sf-btn-secondary">Bu siparişi tekrarla</button>
        </form>
        @if ($order->payment_method === \App\Enums\PaymentMethod::OnAccount->value)
            <p class="mt-2 text-sm {{ $order->isPaid() ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $order->isPaid() ? 'Cari tahsilat alındı.' : 'Cari hesaba yazıldı, tahsilat bekleniyor.' }}
            </p>
        @endif

        <ul class="mt-6 divide-y divide-gray-100 border-y border-gray-100">
            @foreach ($order->items as $item)
                <li class="flex justify-between py-3 text-sm">
                    <span>{{ $item->name }} × {{ $item->quantity }}</span>
                    <span>{{ \App\Support\Storefront\Money::format($item->total) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="mt-4 max-w-sm space-y-1 text-sm">
            <div class="flex justify-between"><dt>Ara toplam</dt><dd>{{ \App\Support\Storefront\Money::format($order->items_subtotal) }}</dd></div>
            @if ((float) $order->discount_total > 0)
                <div class="flex justify-between"><dt>İndirim</dt><dd>-{{ \App\Support\Storefront\Money::format($order->discount_total) }}</dd></div>
            @endif
            <div class="flex justify-between"><dt>Kargo</dt><dd>{{ $order->is_free_shipping ? 'Ücretsiz' : \App\Support\Storefront\Money::format($order->shipping_total) }}</dd></div>
            <div class="flex justify-between font-semibold"><dt>Toplam</dt><dd>{{ \App\Support\Storefront\Money::format($order->grand_total) }}</dd></div>
        </dl>

        <div class="mt-8 grid gap-8 sm:grid-cols-2">
            <div>
                <h2 class="text-lg font-medium">Fatura adresi</h2>
                <div class="mt-3">
                    @include('site.partials.address', ['address' => $order->billing_address])
                </div>
                @if ($order->is_corporate)
                    <p class="mt-3 text-sm text-gray-600">{{ $order->company_title }} · {{ $order->tax_office }} · {{ $order->tax_number }}</p>
                @endif
            </div>
            <div>
                <h2 class="text-lg font-medium">Teslimat adresi</h2>
                <div class="mt-3">
                    @include('site.partials.address', ['address' => $order->shipping_address])
                </div>
            </div>
        </div>

        @if ($order->shipments->isNotEmpty())
            <h2 class="mt-8 text-lg font-medium">Kargo</h2>
            <ul class="mt-3 space-y-2 text-sm text-gray-600">
                @foreach ($order->shipments as $shipment)
                    <li>
                        {{ config('kosar.shipping.carriers.'.$shipment->carrier, $shipment->carrier) }}
                        · {{ $shipment->tracking_number }}
                        @if ($shipment->tracking_url)
                            · <a href="{{ $shipment->tracking_url }}" class="underline" target="_blank" rel="noopener">Takip et</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($order->notes->isNotEmpty())
            <h2 class="mt-8 text-lg font-medium">Sipariş notları</h2>
            <ul class="mt-3 space-y-2 text-sm text-gray-600">
                @foreach ($order->notes as $note)
                    <li>{{ $note->body }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
