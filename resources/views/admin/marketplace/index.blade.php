@extends('admin.layouts.app')

@section('title', 'Pazaryerleri')

@section('content')
    @include('admin.marketplace._nav')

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
                    <tr><td colspan="7" class="py-8 text-center text-ink-500">Hesap yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
