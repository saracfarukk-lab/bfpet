@extends('admin.layouts.app')

@section('title', 'Pazaryerleri')

@section('content')
    @include('admin.marketplace._nav')

    <x-admin.page-intro title="Pazaryerleri" meta="Eşleme, kuyruk ve hesap sağlığı" />

    <div class="admin-metric-grid mb-5">
        <a href="{{ route('admin.marketplace.readiness') }}" class="admin-metric-card {{ ($health['unmatched'] ?? 0) > 0 ? 'admin-metric-card--primary' : '' }}">
            <span class="admin-metric-card__label">Eşleşmemiş ürün</span>
            <strong>{{ $health['unmatched'] ?? 0 }}</strong>
            <small>Yayında, hiç pazaryeri satırı yok</small>
        </a>
        <a href="{{ route('admin.marketplace.products', ['status' => 'none']) }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Gönderime hazır</span>
            <strong>{{ $health['ready'] ?? 0 }}</strong>
            <small>Eşli, henüz gönderilmedi</small>
        </a>
        <a href="{{ route('admin.marketplace.queue', ['status' => 'error']) }}" class="admin-metric-card {{ ($health['error'] ?? 0) > 0 ? 'admin-metric-card--primary' : '' }}">
            <span class="admin-metric-card__label">Sync hata</span>
            <strong>{{ $health['error'] ?? 0 }}</strong>
            <small>Ürün eşleme / gönderim</small>
        </a>
        <a href="{{ route('admin.marketplace.products', ['status' => 'sent']) }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Gönderildi</span>
            <strong>{{ $health['sent'] ?? 0 }}</strong>
            <small>{{ ($health['pending'] ?? 0) }} sonuç bekliyor</small>
        </a>
    </div>

    <div class="admin-metric-grid mb-5">
        <a href="{{ route('admin.marketplace.queue', ['status' => 'pending']) }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Sonuç bekleyen</span>
            <strong>{{ $health['pending'] ?? 0 }}</strong>
            <small>Asenkron job / kuyruk</small>
        </a>
        <a href="{{ route('admin.marketplace.queue') }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Çözülebilir kuyruk</span>
            <strong>{{ $health['awaiting'] ?? 0 }}</strong>
            <small>resolvePending adayları</small>
        </a>
        <a href="{{ route('admin.marketplace.logs', ['level' => 'error']) }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Log hata (24s)</span>
            <strong>{{ $health['log_errors_24h'] ?? 0 }}</strong>
            <small>{{ ($health['live'] ?? false) ? 'Canlı yazma açık' : 'Dry-run modu' }}</small>
        </a>
        <a href="{{ route('admin.marketplace.readiness') }}" class="admin-metric-card">
            <span class="admin-metric-card__label">Hazırlık kontrolü</span>
            <strong>→</strong>
            <small>Barkod / marka / kategori skorları</small>
        </a>
    </div>

    @if (($health['account_warnings'] ?? []) !== [])
        <section class="kg-card mb-5 p-4">
            <div class="admin-card-head mb-3">
                <h2 class="admin-card-title">Hesap uyarıları</h2>
            </div>
            <ul class="space-y-2">
                @foreach ($health['account_warnings'] as $warning)
                    <li class="admin-signal-row">
                        <a href="{{ $warning['url'] }}" class="text-sm text-ink-700 hover:underline">
                            {{ $warning['label'] }} — {{ $warning['issue'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (($health['by_channel'] ?? []) !== [])
        <section class="kg-card mb-5 overflow-hidden">
            <div class="admin-card-head px-4 pt-4">
                <h2 class="admin-card-title">Kanal sağlığı</h2>
                <a href="{{ route('admin.marketplace.queue') }}" class="admin-card-link">Kuyruğa git</a>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Kanal</th>
                            <th>Hazır</th>
                            <th>Hata</th>
                            <th>Bekleyen</th>
                            <th>Gönderildi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($health['by_channel'] as $channel)
                            <tr>
                                <td class="font-medium">{{ $channel['label'] }}</td>
                                <td class="tabular-nums">
                                    @if (($channel['ready'] ?? 0) > 0)
                                        <a href="{{ route('admin.marketplace.products', ['marketplace' => $channel['marketplace'], 'status' => 'none']) }}" class="text-brand-600 hover:underline">{{ $channel['ready'] }}</a>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td class="tabular-nums">
                                    @if ($channel['error'] > 0)
                                        <a href="{{ route('admin.marketplace.queue', ['marketplace' => $channel['marketplace'], 'status' => 'error']) }}" class="text-red-700 hover:underline">{{ $channel['error'] }}</a>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td class="tabular-nums">
                                    @if ($channel['pending'] > 0)
                                        <a href="{{ route('admin.marketplace.queue', ['marketplace' => $channel['marketplace'], 'status' => 'pending']) }}" class="text-amber-800 hover:underline">{{ $channel['pending'] }}</a>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td class="tabular-nums text-ink-600">{{ $channel['sent'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Pazaryeri</th>
                    <th>Durum</th>
                    <th>Marj</th>
                    <th>Ürün</th>
                    <th>Kimlik</th>
                    <th>Son senkron</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr>
                        <td class="font-medium">{{ $account->label }}</td>
                        <td>
                            @if ($account->is_active)
                                <span class="kg-badge bg-emerald-100 text-emerald-800">Aktif</span>
                            @else
                                <span class="kg-badge bg-ink-100 text-ink-600">Pasif</span>
                            @endif
                            @if (! $account->marketplace->supportsProductApi())
                                <span class="ml-1 text-xs text-ink-500">XML feed</span>
                            @endif
                        </td>
                        <td>
                            {{ $account->price_markup }}
                            {{ $account->price_markup_type === 'fixed' ? '₺' : '%' }}
                        </td>
                        <td>{{ $account->listings_count }}</td>
                        <td class="text-xs text-ink-500">{{ $account->hasCredentials() ? 'Tanımlı (maskeli)' : 'Eksik' }}</td>
                        <td class="text-xs text-ink-500">
                            Fiyat: {{ $account->last_price_stock_sync_at?->format('d.m.Y H:i') ?: '—' }}<br>
                            Sipariş: {{ $account->last_order_fetch_at?->format('d.m.Y H:i') ?: '—' }}
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.marketplace.edit', $account) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                            @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                <form method="POST" action="{{ route('admin.marketplace.test', $account) }}" class="inline">
                                    @csrf
                                    <button class="ml-3 text-sm text-ink-600 hover:underline">Bağlantı test</button>
                                </form>
                                @if ($account->marketplace->supportsProductApi())
                                    <form method="POST" action="{{ route('admin.marketplace.sync-price-stock', $account) }}" class="inline">
                                        @csrf
                                        <button class="ml-3 text-sm text-ink-600 hover:underline">Fiyat/stok</button>
                                    </form>
                                @endif
                                @if ($account->marketplace->supportsOrderApi())
                                    <form method="POST" action="{{ route('admin.marketplace.fetch-orders', $account) }}" class="inline">
                                        @csrf
                                        <button class="ml-3 text-sm text-ink-600 hover:underline">Sipariş çek</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="admin-empty">Hesap yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
