@extends('admin.layouts.app')

@section('title', $customer->fullName())

@section('content')
    @php
        $ltv = (float) ($customer->orders_sum_grand_total ?? 0);
        $orderCount = (int) ($customer->orders_count ?? $customer->orders->count());
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold">{{ $customer->fullName() }}</h2>
            <p class="text-sm text-ink-500">{{ $customer->email }} · {{ $customer->phone ?: 'telefon yok' }}</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="kg-badge {{ $customer->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                    {{ $customer->is_active ? 'Aktif' : 'Pasif' }}
                </span>
                <span class="kg-badge bg-ink-100 text-ink-700">
                    {{ $customer->accepts_marketing ? 'Pazarlama izni var' : 'Pazarlama izni yok' }}
                </span>
            </div>
        </div>
        @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}">
                    @csrf
                    <button class="kg-btn-secondary">{{ $customer->is_active ? 'Pasife al' : 'Aktifleştir' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.customers.marketing', $customer) }}">
                    @csrf
                    <button class="kg-btn-secondary">
                        {{ $customer->accepts_marketing ? 'Pazarlama iznini kapat' : 'Pazarlama izni ver' }}
                    </button>
                </form>
            </div>
        @endcan
    </div>

    <div class="admin-metric-grid mb-6">
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Sipariş</span>
            <strong>{{ $orderCount }}</strong>
        </div>
        <div class="admin-metric-card admin-metric-card--primary">
            <span class="admin-metric-card__label">Toplam ciro (LTV)</span>
            <strong>{{ number_format($ltv, 2, ',', '.') }} ₺</strong>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Son giriş</span>
            <strong class="text-base">{{ $customer->last_login_at?->format('d.m.Y H:i') ?: '—' }}</strong>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Kayıt</span>
            <strong class="text-base">{{ $customer->created_at?->format('d.m.Y') }}</strong>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="kg-card p-5">
            <h3 class="font-medium">Adresler</h3>
            <ul class="mt-3 space-y-3 text-sm">
                @forelse ($customer->addresses as $address)
                    <li class="rounded-lg border border-ink-100 p-3">
                        <span class="text-xs font-semibold tracking-wide text-ink-500 uppercase">{{ $address->type }}</span>
                        <p class="mt-1">{{ $address->address_line_1 }}</p>
                        @if ($address->address_line_2)<p>{{ $address->address_line_2 }}</p>@endif
                        <p class="text-ink-500">{{ $address->city }} {{ $address->postcode }}</p>
                    </li>
                @empty
                    <li class="text-ink-500">Adres yok.</li>
                @endforelse
            </ul>
        </div>
        <div class="kg-card p-5">
            <h3 class="font-medium">Siparişler</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($customer->orders as $order)
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-ink-100 px-3 py-2">
                        <div>
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:underline">{{ $order->number }}</a>
                            <div class="text-xs text-ink-500">{{ $order->placed_at?->format('d.m.Y') }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-medium">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</div>
                            <span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                        </div>
                    </li>
                @empty
                    <li class="text-ink-500">Sipariş yok.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
