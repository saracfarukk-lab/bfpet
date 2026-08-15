@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-xl py-16">
        <h1 class="text-3xl font-medium text-gray-950">Siparişiniz alındı</h1>
        <p class="mt-4 text-gray-600">Sipariş numaranız <strong>{{ $order->number }}</strong>.</p>
        <p class="mt-2 text-sm text-gray-500">{{ $order->status->label() }} · {{ $order->payment_method_title }}</p>
        <p class="mt-2 text-lg font-semibold">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="/" class="sf-btn-primary">Alışverişe dön</a>
            @auth('customer')
                <a href="{{ route('account.orders.show', $order->number) }}" class="sf-btn-secondary">Siparişi gör</a>
            @endauth
        </div>
    </div>
    <script>
        if (window.top !== window.self) {
            window.top.location = window.location.href;
        }
    </script>
@endsection
