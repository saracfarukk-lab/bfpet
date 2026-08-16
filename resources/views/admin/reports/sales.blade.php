@extends('admin.layouts.app')

@section('title', 'Satış raporu')

@section('content')
    <div class="admin-toolbar mb-5">
        <div class="admin-page-intro">
            <h2 class="text-lg font-semibold text-ink-900">Satış / kanal raporu</h2>
            <p class="text-sm text-ink-500">
                {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d.m.Y') }}
                –
                {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d.m.Y') }}
                · ciro: hazırlanıyor / beklemede / tamamlandı
            </p>
        </div>
    </div>

    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div>
            <label class="kg-label text-xs" for="from">Başlangıç</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label text-xs" for="to">Bitiş</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label text-xs" for="via">Kanal</label>
            <select id="via" name="via" class="kg-field">
                <option value="">Tümü</option>
                @foreach ($channels as $value => $label)
                    <option value="{{ $value }}" @selected($filters['via'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="kg-btn-secondary">Uygula</button>
        <a href="{{ route('admin.reports.sales') }}" class="pb-2 text-sm text-ink-500 hover:underline">Sıfırla</a>
    </form>

    <div class="admin-metric-grid mb-6">
        <div class="admin-metric-card admin-metric-card--primary">
            <span class="admin-metric-card__label">Ciro</span>
            <strong>{{ \App\Support\Storefront\Money::format($report['totals']['revenue']) }}</strong>
            <small>{{ number_format($report['totals']['revenue_orders']) }} ciro siparişi</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Sipariş</span>
            <strong>{{ number_format($report['totals']['orders']) }}</strong>
            <small>Tüm durumlar</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Ort. sepet</span>
            <strong>{{ \App\Support\Storefront\Money::format($report['totals']['aov']) }}</strong>
            <small>Ciro siparişleri</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Ödenen</span>
            <strong>{{ number_format($report['totals']['paid']) }}</strong>
            <small>paid_at dolu</small>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="kg-card overflow-hidden">
            <div class="admin-card-head border-b border-ink-100 px-5 py-3">
                <h3 class="admin-card-title text-sm font-semibold text-ink-900">Kanal kırılımı</h3>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Kanal</th>
                            <th>Sipariş</th>
                            <th>Ciro</th>
                            <th>Pay</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['channels'] as $row)
                            <tr>
                                <td class="font-medium">{{ $row['label'] }}</td>
                                <td>{{ number_format($row['orders']) }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($row['revenue']) }}</td>
                                <td>
                                    <div class="admin-report-bar" title="%{{ $row['share'] }}">
                                        <span class="admin-report-bar__fill" style="width: {{ min(100, $row['share']) }}%"></span>
                                        <span class="admin-report-bar__label">%{{ number_format($row['share'], 1) }}</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="admin-empty">Bu aralıkta sipariş yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="kg-card overflow-hidden">
            <div class="admin-card-head border-b border-ink-100 px-5 py-3">
                <h3 class="admin-card-title text-sm font-semibold text-ink-900">Durum kırılımı</h3>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Durum</th>
                            <th>Sipariş</th>
                            <th>Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['statuses'] as $row)
                            <tr>
                                <td><span class="kg-badge {{ $row['status']->badgeClasses() }}">{{ $row['label'] }}</span></td>
                                <td>{{ number_format($row['orders']) }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($row['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="admin-empty">Veri yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="kg-card overflow-hidden">
            <div class="admin-card-head border-b border-ink-100 px-5 py-3">
                <h3 class="admin-card-title text-sm font-semibold text-ink-900">Ödeme yöntemi (ciro)</h3>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Yöntem</th>
                            <th>Sipariş</th>
                            <th>Ciro</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['payments'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td>{{ number_format($row['orders']) }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($row['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="admin-empty">Veri yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="kg-card overflow-hidden">
            <div class="admin-card-head border-b border-ink-100 px-5 py-3">
                <h3 class="admin-card-title text-sm font-semibold text-ink-900">En çok satanlar</h3>
            </div>
            <div class="admin-table-wrap">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Ürün</th>
                            <th>Adet</th>
                            <th>Ciro</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['top_products'] as $row)
                            <tr>
                                <td class="max-w-xs truncate font-medium">{{ $row['name'] }}</td>
                                <td>{{ number_format($row['qty']) }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($row['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="admin-empty">Veri yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="kg-card mt-5 overflow-hidden">
        <div class="admin-card-head border-b border-ink-100 px-5 py-3">
            <h3 class="admin-card-title text-sm font-semibold text-ink-900">Günlük ciro</h3>
        </div>
        <div class="space-y-2 p-5">
            @forelse ($report['daily'] as $day)
                <div class="admin-report-day">
                    <span class="admin-report-day__date">{{ $day['label'] }}</span>
                    <div class="admin-report-bar admin-report-bar--wide">
                        <span class="admin-report-bar__fill" style="width: {{ $day['pct'] }}%"></span>
                    </div>
                    <span class="admin-report-day__meta">
                        {{ number_format($day['orders']) }} · {{ \App\Support\Storefront\Money::format($day['revenue']) }}
                    </span>
                </div>
            @empty
                <p class="admin-empty py-6">Günlük veri yok.</p>
            @endforelse
        </div>
    </section>
@endsection
