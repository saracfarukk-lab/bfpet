@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Hesabım</h1>
        @include('site.account._nav')
        <p class="text-gray-600">Merhaba {{ $customer->fullName() }}.</p>

        @include('site.partials.quick-order-errors')

        @if ($credit)
            <div class="mt-8 grid gap-4 sm:grid-cols-3" aria-label="Cari hesap">
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm text-gray-500">Cari limit</p>
                    <p class="mt-1 text-2xl font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($credit['limit']) }}</p>
                </div>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm text-gray-500">Tahsil edilmemiş cari siparişler</p>
                    <p class="mt-1 text-2xl font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($credit['used']) }}</p>
                </div>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm text-gray-500">Kullanılabilir limit</p>
                    <p class="mt-1 text-2xl font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($credit['available']) }}</p>
                </div>
            </div>
        @endif

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('account.quick-order') }}" class="sf-btn-primary">Hızlı sipariş</a>
            @if ($customer->orders->isNotEmpty())
                <form method="POST" action="{{ route('account.orders.reorder', $customer->orders->first()->number) }}">
                    @csrf
                    <button type="submit" class="sf-btn-secondary">Son siparişi tekrarla (#{{ $customer->orders->first()->number }})</button>
                </form>
            @endif
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('account.orders') }}" class="rounded-theme-base border border-gray-100 p-5 hover:border-gray-300">
                <p class="text-2xl font-medium text-gray-950">{{ $orderCount }}</p>
                <p class="mt-1 text-sm text-gray-500">Sipariş</p>
            </a>
            <a href="{{ route('account.addresses') }}" class="rounded-theme-base border border-gray-100 p-5 hover:border-gray-300">
                <p class="text-2xl font-medium text-gray-950">{{ $customer->addresses->count() }}</p>
                <p class="mt-1 text-sm text-gray-500">Kayıtlı adres</p>
            </a>
            <a href="{{ route('account.profile') }}" class="rounded-theme-base border border-gray-100 p-5 hover:border-gray-300">
                <p class="text-sm font-medium text-gray-950">Hesap bilgileri</p>
                <p class="mt-1 text-sm text-gray-500">{{ $customer->email }}</p>
            </a>
        </div>

        <h2 class="mt-10 text-lg font-medium">Son siparişler</h2>
        @if ($customer->orders->isEmpty())
            <p class="mt-3 text-sm text-gray-500">Henüz siparişiniz yok.</p>
            <a href="/" class="sf-btn-secondary mt-4">Alışverişe başla</a>
        @else
            <ul class="mt-4 divide-y divide-gray-100 border-y border-gray-100">
                @foreach ($customer->orders as $order)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <a href="{{ route('account.orders.show', $order->number) }}" class="font-medium hover:underline">#{{ $order->number }}</a>
                        <span class="text-gray-500">{{ $order->placed_at?->format('d.m.Y') }}</span>
                        <span>{{ $order->status->label() }}</span>
                        <span>{{ \App\Support\Storefront\Money::format($order->grand_total) }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('account.orders') }}" class="mt-4 inline-flex text-sm text-gray-600 hover:underline">Tüm siparişler</a>
        @endif
    </div>
@endsection
