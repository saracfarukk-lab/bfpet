@extends('admin.layouts.app')

@section('title', 'İadeler')

@section('content')
    <x-admin.page-intro title="İadeler" :meta="'Sipariş iade / RMA · '.number_format($returns->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.returns.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.returns.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
               @class(['admin-status-chip', 'is-active' => request('status') === $status->value])>
                {{ $status->label() }}
            </a>
        @endforeach
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="RMA veya sipariş no">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.returns.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                <a href="{{ route('admin.returns.create') }}" class="kg-btn-primary">Yeni iade</a>
            @endcan
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$returns->firstItem() ? $returns->firstItem().'–'.$returns->lastItem().' / '.number_format($returns->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>RMA</th>
                    <th>Sipariş</th>
                    <th>Satır</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>Tarih</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($returns as $return)
                    <tr>
                        <td class="font-medium">{{ $return->number }}</td>
                        <td>
                            <a href="{{ route('admin.orders.show', $return->order) }}" class="text-brand-600 hover:underline">{{ $return->order->number }}</a>
                        </td>
                        <td>{{ $return->items->sum('quantity') }} adet</td>
                        <td class="tabular-nums">{{ \App\Support\Storefront\Money::format($return->refund_amount) }}</td>
                        <td><span class="kg-badge {{ $return->status->badgeClasses() }}">{{ $return->status->label() }}</span></td>
                        <td class="text-sm text-ink-500 whitespace-nowrap">{{ $return->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.returns.show', $return) }}" class="kg-btn-ghost px-2 py-1 text-xs">Aç</a>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="7" title="İade kaydı yok" description="Açık veya geçmiş RMA bulunmuyor.">
                        @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                            <a href="{{ route('admin.returns.create') }}" class="kg-btn-primary">Yeni iade</a>
                        @endcan
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $returns->links() }}</div>
@endsection
