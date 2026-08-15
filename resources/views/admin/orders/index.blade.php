@extends('admin.layouts.app')

@section('title', 'Siparişler')

@section('content')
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

    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="kg-card flex flex-1 flex-wrap items-end gap-3 p-4">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Sipariş no veya müşteri">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
            <a href="{{ route('admin.orders.create') }}" class="kg-btn-primary">Yeni sipariş</a>
        @endcan
    </div>

    <form method="POST" action="{{ route('admin.orders.bulk-destroy') }}" data-confirm="Seçili siparişler silinsin mi?">
        @csrf
        @method('DELETE')
        @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
            <div class="mb-3">
                <button class="kg-btn-danger text-xs">Seçilenleri sil</button>
            </div>
        @endcan
    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
                <thead>
                    <tr>
                        @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                            <th><input type="checkbox" data-check-all></th>
                        @endcan
                        <th>No</th>
                        <th>Müşteri</th>
                        <th>Ödeme</th>
                        <th>Tutar</th>
                        <th>Durum</th>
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
                                @if ($order->customer?->email)
                                    <div class="text-xs text-ink-500">{{ $order->customer->email }}</div>
                                @endif
                            </td>
                            <td class="text-sm text-ink-600">{{ $order->payment_method_title ?: ($order->payment_method ?: '—') }}</td>
                            <td class="font-medium">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                            <td><span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span></td>
                            <td class="text-ink-500">{{ $order->placed_at?->format('d.m.Y H:i') }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-medium text-brand-600 hover:underline">Aç</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-ink-500">Sipariş yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    </form>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
