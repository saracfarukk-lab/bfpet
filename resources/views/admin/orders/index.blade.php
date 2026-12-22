@extends('admin.layouts.app')

@section('title', 'Siparişler')

@section('content')
    <x-admin.page-intro title="Siparişler" :meta="'Satış siparişleri · '.number_format($orders->total(), 0, ',', '.').($hasActiveFilters ? ' · filtre aktif' : '')" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.orders.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
            <span class="admin-status-chip__count">{{ $statusCounts['all'] ?? $orders->total() }}</span>
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.orders.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
               @class(['admin-status-chip', 'is-active' => request('status') === $status->value])>
                {{ $status->label() }}
                <span class="admin-status-chip__count">{{ $statusCounts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="min-w-44 flex-1">
                <label for="order-q" class="kg-label text-xs">Ara</label>
                <input id="order-q" type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Sipariş no, kupon veya müşteri">
            </div>
            <div>
                <label for="date_from" class="kg-label text-xs">Başlangıç</label>
                <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="kg-field">
            </div>
            <div>
                <label for="date_to" class="kg-label text-xs">Bitiş</label>
                <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="kg-field">
            </div>
            <div>
                <label for="payment" class="kg-label text-xs">Ödeme durumu</label>
                <select id="payment" name="payment" class="kg-field">
                    <option value="">Tümü</option>
                    <option value="paid" @selected(request('payment') === 'paid')>Ödendi</option>
                    <option value="unpaid" @selected(request('payment') === 'unpaid')>Ödenmedi</option>
                </select>
            </div>
            <div>
                <label for="payment_method" class="kg-label text-xs">Ödeme yöntemi</label>
                <select id="payment_method" name="payment_method" class="kg-field max-w-44">
                    <option value="">Tümü</option>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}" @selected(request('payment_method') === $method->value)>{{ $method->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="via" class="kg-label text-xs">Kanal</label>
                <select id="via" name="via" class="kg-field">
                    <option value="">Tümü</option>
                    @foreach ($channels as $value => $label)
                        <option value="{{ $value }}" @selected(request('via') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="shipment" class="kg-label text-xs">Kargo</label>
                <select id="shipment" name="shipment" class="kg-field">
                    <option value="">Tümü</option>
                    <option value="1" @selected(request('shipment') === '1')>Kargosu var</option>
                    <option value="0" @selected(request('shipment') === '0')>Kargosu yok</option>
                </select>
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if ($hasActiveFilters)
                <a href="{{ route('admin.orders.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            @can(\App\Support\Auth\Permissions::ORDERS_VIEW)
                <a href="{{ route('admin.orders.export', request()->query()) }}" class="kg-btn-secondary">CSV dışa aktar</a>
            @endcan
            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                <a href="{{ route('admin.orders.create') }}" class="kg-btn-primary">Yeni sipariş</a>
            @endcan
        </div>
    </div>

    <form method="POST" action="{{ route('admin.orders.bulk') }}" data-bulk-orders>
        @csrf
        @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
            <div class="admin-bulk-bar admin-bulk-bar--sticky" data-bulk-bar>
                <span class="text-sm font-medium text-ink-600 tabular-nums" data-bulk-selected>0 seçili</span>
                <label class="kg-label text-xs sr-only" for="bulk_action">Toplu işlem</label>
                <select id="bulk_action" name="bulk_action" class="kg-field max-w-48" data-bulk-action>
                    <option value="status">Durum değiştir</option>
                    <option value="delete">Seçilenleri sil</option>
                </select>
                <label class="kg-label text-xs sr-only" for="bulk_status">Yeni durum</label>
                <select id="bulk_status" name="status" class="kg-field max-w-48" data-bulk-status>
                    <option value="">Durum seçin</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="kg-btn-secondary text-xs">Uygula</button>
            </div>
        @endcan
        <div class="kg-card overflow-hidden">
            <div class="admin-table-wrap">
                <table class="kg-table kg-table-dense">
                    <thead>
                        <tr>
                            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                                <th><input type="checkbox" data-check-all></th>
                            @endcan
                            <th>No</th>
                            <th>Müşteri</th>
                            <th>Kanal</th>
                            <th>Ödeme</th>
                            <th>Tutar</th>
                            <th>Durum</th>
                            <th>Kargo</th>
                            <th>Tarih</th>
                            <th class="text-right">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                                    <td><input type="checkbox" name="orders[]" value="{{ $order->id }}"></td>
                                @endcan
                                <td class="font-medium">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-brand-600 hover:underline">{{ $order->number }}</a>
                                </td>
                                <td>
                                    <div>{{ $order->customerName() }}</div>
                                    @if ($order->customer?->contactEmail())
                                        <div class="text-xs text-ink-500">{{ $order->customer->email }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="kg-badge bg-ink-100 text-ink-700">{{ $order->channelLabel() }}</span>
                                </td>
                                <td class="text-sm">
                                    <div class="text-ink-700">{{ $order->payment_method_title ?: ($order->payment_method ?: '—') }}</div>
                                    @if ($order->isPaid())
                                        <span class="kg-badge bg-emerald-100 text-emerald-800">Ödendi</span>
                                    @else
                                        <span class="kg-badge bg-amber-100 text-amber-800">Ödenmedi</span>
                                    @endif
                                </td>
                                <td class="font-medium tabular-nums">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                                <td><span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span></td>
                                <td class="text-sm text-ink-600">
                                    @if (($order->shipments_count ?? 0) > 0)
                                        <span class="kg-badge bg-blue-100 text-blue-800">Var</span>
                                    @else
                                        <span class="text-ink-400">—</span>
                                    @endif
                                </td>
                                <td class="text-ink-500 whitespace-nowrap">{{ $order->placed_at?->format('d.m.Y H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-medium text-brand-600 hover:underline">Aç</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="admin-empty">Sipariş yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
