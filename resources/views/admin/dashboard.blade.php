@extends('admin.layouts.app')

@section('title', 'Özet')

@section('content')
    <section class="admin-dash-hero">
        <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <p class="admin-dash-hero__kicker">Koşar Grup · Yönetim</p>
                <h2 class="admin-dash-hero__title">
                    {{ auth()->user()?->name }}
                </h2>
                <p class="admin-dash-hero__text">
                    Operasyon merkezi — bugün neye müdahale etmelisiniz?
                </p>
                <div class="admin-dash-hero__meta">
                    <span>{{ now()->timezone(config('app.timezone'))->translatedFormat('d F Y, l') }}</span>
                    <span>{{ $ordersToday }} sipariş bugün</span>
                    <span>{{ number_format($todayRevenue, 0, ',', '.') }} ₺ ciro</span>
                    <span>{{ $actionItemCount }} açık görev</span>
                </div>
            </div>
            <div class="admin-dash-hero__actions">
                @can(\App\Support\Auth\Permissions::ORDERS_VIEW)
                    <a href="{{ route('admin.orders.index') }}" class="kg-btn-primary">Siparişleri yönet</a>
                @endcan
                @can(\App\Support\Auth\Permissions::ORDERS_VIEW)
                    <a href="{{ route('admin.reports.sales') }}" class="kg-btn-secondary">Satış raporu</a>
                @endcan
                <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary">Mağazayı aç</a>
            </div>
        </div>
    </section>

    <section class="kg-card mb-6 p-5" aria-labelledby="action-inbox-heading">
        <div class="admin-card-head">
            <h2 id="action-inbox-heading" class="admin-card-title">Aksiyon merkezi</h2>
            @if ($actionItemCount > 0)
                <span class="kg-badge bg-amber-100 text-amber-800">{{ $actionItemCount }} görev</span>
            @endif
        </div>
        <p class="mt-2 text-sm text-ink-500">
            Panel içi görev listesi (sipariş, stok, iade, pazaryeri). Telegram anlık bildirim kanalıdır; görev panosu değildir.
            @can(\App\Support\Auth\Permissions::SETTINGS_MANAGE)
                <a href="{{ route('admin.integrations.telegram.edit') }}" class="font-medium text-brand-600 hover:underline">Telegram ayarları</a>
            @endcan
        </p>

        @if ($actionItems === [])
            <p class="admin-empty mt-4">Şu an müdahale gerektiren açık görev yok.</p>
        @else
            <ul class="admin-action-inbox mt-4">
                @foreach ($actionItems as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="admin-action-inbox__item admin-action-inbox__item--{{ $item['severity'] }}">
                            <span class="admin-action-inbox__count tabular-nums">{{ $item['count'] }}</span>
                            <span class="admin-action-inbox__body">
                                <span class="admin-action-inbox__title">{{ $item['title'] }}</span>
                                <span class="admin-action-inbox__detail">{{ $item['detail'] }}</span>
                            </span>
                            <span class="admin-action-inbox__go" aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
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

    <section class="kg-card mb-6 p-5" aria-labelledby="daily-revenue-heading">
        <div class="admin-card-head">
            <h2 id="daily-revenue-heading" class="admin-card-title">Son 14 gün ciro</h2>
            @can(\App\Support\Auth\Permissions::ORDERS_VIEW)
                <a href="{{ route('admin.reports.sales') }}" class="admin-card-link">Detaylı rapor</a>
            @endcan
        </div>
        <div class="admin-chart mt-4" role="img" aria-label="Son 14 günün günlük cirosu">
            <div class="admin-spark-bars">
                @foreach ($dailyRevenue as $day)
                    <div class="admin-spark-bars__col"
                         title="{{ $day['label'] }}: {{ number_format($day['revenue'], 2, ',', '.') }} ₺ · {{ $day['orders'] }} sipariş">
                        <div class="admin-spark-bars__track">
                            <span class="admin-spark-bars__fill {{ $day['pct'] <= 0 ? 'is-empty' : '' }}"
                                  style="height: {{ max(4, $day['pct']) }}%"></span>
                        </div>
                        <span class="admin-spark-bars__label">{{ $day['short'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="admin-spark-bars__legend">
                <span>{{ $dailyRevenue->first()['label'] ?? '' }}</span>
                <span>{{ $dailyRevenue->last()['label'] ?? '' }}</span>
            </div>
        </div>
    </section>

    <div class="admin-dash-grid">
        <section class="kg-card p-5 min-w-0">
            <div class="admin-card-head">
                <h2 class="admin-card-title">Son siparişler</h2>
                <a href="{{ route('admin.orders.index') }}" class="admin-card-link">Tümü</a>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table kg-table-dense">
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
                                <td class="max-w-[12rem] truncate">{{ $order->customerName() }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                                <td><span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span></td>
                                <td class="whitespace-nowrap text-ink-500">{{ $order->placed_at?->format('d.m.Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="admin-empty">Henüz sipariş yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="admin-dash-side">
            <section class="kg-card p-5">
                <h2 class="admin-card-title">Sipariş durumları</h2>
                <ul class="mt-4 space-y-3">
                    @forelse ($statusBreakdown as $row)
                        <li>
                            <div class="admin-signal-row mb-1.5">
                                <a href="{{ route('admin.orders.index', ['status' => $row['status']->value]) }}" class="truncate text-sm text-ink-700 hover:underline">
                                    {{ $row['status']->label() }}
                                </a>
                                <span class="text-sm font-semibold tabular-nums text-ink-900">{{ $row['total'] }}</span>
                            </div>
                            <div class="admin-report-bar" title="%{{ $row['pct'] }}">
                                <span class="admin-report-bar__fill" style="width: {{ min(100, $row['pct']) }}%"></span>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-ink-500">Veri yok</li>
                    @endforelse
                </ul>
            </section>

            <section class="kg-card p-5">
                <div class="admin-card-head">
                    <h2 class="admin-card-title">Son işlemler</h2>
                    @can(\App\Support\Auth\Permissions::LOGS_VIEW)
                        <a href="{{ route('admin.activity-logs.index') }}" class="admin-card-link">Tümü</a>
                    @endcan
                </div>
                <ul class="mt-4 space-y-3">
                    @forelse ($recentActivity as $log)
                        <li class="admin-activity-row">
                            <p class="admin-activity-row__text">{{ $log->description ?: $log->event }}</p>
                            <p class="admin-activity-row__meta">
                                <span>{{ $log->user_name ?: 'Sistem' }}</span>
                                <span>{{ $log->created_at?->format('d.m.Y H:i') }}</span>
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-ink-500">Henüz işlem kaydı yok.</li>
                    @endforelse
                </ul>
            </section>

            <section class="kg-card p-5">
                <h2 class="admin-card-title">Güvenlik</h2>
                <dl class="mt-4 space-y-2.5">
                    @foreach ($safety as $channel => $enabled)
                        <div class="admin-signal-row">
                            <dt>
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

    <section class="kg-card mt-5 p-5">
        <div class="admin-card-head">
            <h2 class="admin-card-title">En çok satanlar</h2>
        </div>
        @if ($topProducts->isNotEmpty())
            <ul class="mt-4 space-y-3">
                @foreach ($topProducts as $item)
                    @php
                        $pct = round(((int) $item->sold_qty / max(1, $topSoldMax)) * 100, 1);
                    @endphp
                    <li>
                        <div class="admin-signal-row mb-1.5 gap-3">
                            <span class="min-w-0 truncate text-sm font-medium text-ink-800">{{ $item->name }}</span>
                            <span class="shrink-0 text-xs tabular-nums text-ink-500">
                                {{ (int) $item->sold_qty }} adet · {{ \App\Support\Storefront\Money::format((float) $item->revenue) }}
                            </span>
                        </div>
                        <div class="admin-report-bar admin-report-bar--wide">
                            <span class="admin-report-bar__fill" style="width: {{ min(100, $pct) }}%"></span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="admin-empty mt-4">Henüz satış verisi yok.</p>
        @endif
    </section>
@endsection
