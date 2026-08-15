@extends('admin.layouts.app')

@section('title', 'Özet')

@section('content')
    <section class="mb-6 flex flex-col gap-4 rounded-2xl border border-ink-200 bg-white p-5 shadow-xs lg:flex-row lg:items-end lg:justify-between lg:p-6">
        <div>
            <p class="text-xs font-semibold tracking-wide text-ink-500 uppercase">Kontrol merkezi</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-ink-900">
                Hoş geldiniz, {{ auth()->user()?->name }}
            </h2>
            <p class="mt-1 text-sm text-ink-500">
                Satış, sipariş, stok ve müşteri aksiyonlarını tek ekrandan takip edin.
            </p>
            <div class="mt-3 flex flex-wrap gap-3 text-xs text-ink-500">
                <span>{{ now()->timezone(config('app.timezone'))->translatedFormat('d F Y, l') }}</span>
                <span>{{ $ordersToday }} sipariş bugün</span>
                <span>{{ number_format($todayRevenue, 0, ',', '.') }} ₺ ciro</span>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can(\App\Support\Auth\Permissions::ORDERS_VIEW)
                <a href="{{ route('admin.orders.index') }}" class="kg-btn-primary">Siparişleri yönet</a>
            @endcan
            <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary">Mağazayı aç</a>
        </div>
    </section>

    <div class="admin-metric-grid mb-6">
        <a href="{{ route('admin.orders.index') }}" class="admin-metric-card admin-metric-card--primary">
            <span class="admin-metric-card__label">Bu ay ciro</span>
            <strong>{{ number_format($monthlyRevenue, 2, ',', '.') }} ₺</strong>
            <small>{{ $ordersThisMonth }} sipariş · {{ $orderGrowth >= 0 ? '+' : '' }}{{ $orderGrowth }}% geçen aya</small>
        </a>
        <a href="{{ route('admin.orders.index') }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Bugün</span>
            <strong>{{ number_format($todayRevenue, 2, ',', '.') }} ₺</strong>
            <small>{{ $ordersToday }} sipariş</small>
        </a>
        <a href="{{ route('admin.orders.index') }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Ortalama sepet</span>
            <strong>{{ number_format($averageOrder, 2, ',', '.') }} ₺</strong>
            <small>Bu ay (ödenen siparişler)</small>
        </a>
        <a href="{{ route('admin.products.index', ['low_stock' => 1]) }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Stok riski</span>
            <strong>{{ $outOfStock + $lowStock }}</strong>
            <small>{{ $outOfStock }} tükendi · {{ $lowStock }} kritik</small>
        </a>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="kg-card p-5 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-ink-900">Son siparişler</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-brand-600 hover:underline">Tümü</a>
            </div>
            <div class="overflow-x-auto">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Müşteri</th>
                            <th>Tutar</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:underline">
                                        {{ $order->number }}
                                    </a>
                                </td>
                                <td>{{ $order->customerName() }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                                <td><span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span></td>
                                <td class="text-ink-500">{{ $order->placed_at?->format('d.m.Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-ink-500">Henüz sipariş yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-5">
            <section class="kg-card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Sipariş durumları</h2>
                <ul class="mt-4 space-y-2">
                    @forelse ($statusBreakdown as $row)
                        <li class="flex items-center justify-between gap-3 text-sm">
                            <a href="{{ route('admin.orders.index', ['status' => $row['status']->value]) }}" class="text-ink-700 hover:underline">
                                {{ $row['status']->label() }}
                            </a>
                            <span class="font-semibold tabular-nums text-ink-900">{{ $row['total'] }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-ink-500">Veri yok</li>
                    @endforelse
                </ul>
            </section>

            <section class="kg-card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Sinyaller</h2>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-600">Kritik / tükenen stok</dt>
                        <dd class="font-semibold">{{ $outOfStock + $lowStock }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-600">Yeni iletişim</dt>
                        <dd class="font-semibold">{{ $unreadContacts }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-600">Aktif panel kullanıcı</dt>
                        <dd class="font-semibold">{{ $userCount }}</dd>
                    </div>
                </dl>
            </section>

            <section class="kg-card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Güvenlik</h2>
                <dl class="mt-4 space-y-2">
                    @foreach ($safety as $channel => $enabled)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-sm text-ink-600">
                                {{ match ($channel) {
                                    'allow_live_writes' => 'Ana sigorta',
                                    'payment' => 'Ödeme',
                                    'marketplace' => 'Pazaryerleri',
                                    'common_panel' => 'Ortak Panel',
                                    'notifications' => 'Bildirimler',
                                    default => $channel,
                                } }}
                            </dt>
                            <dd>
                                @if ($enabled)
                                    <span class="kg-badge bg-amber-100 text-amber-800">açık</span>
                                @else
                                    <span class="kg-badge bg-ink-100 text-ink-600">kapalı</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>

    @if ($topProducts->isNotEmpty())
        <section class="kg-card mt-5 p-5">
            <h2 class="mb-4 text-sm font-semibold text-ink-900">En çok satanlar</h2>
            <div class="overflow-x-auto">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Ürün</th>
                            <th>Adet</th>
                            <th>Ciro</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topProducts as $item)
                            <tr>
                                <td>{{ $item->name }}</td>
                                <td class="tabular-nums">{{ (int) $item->sold_qty }}</td>
                                <td>{{ \App\Support\Storefront\Money::format((float) $item->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
