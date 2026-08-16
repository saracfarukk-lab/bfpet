@extends('admin.layouts.app')

@section('title', 'Pazaryeri ürünleri')

@section('content')
    @include('admin.marketplace._nav')

    @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
        <form method="POST" action="{{ route('admin.marketplace.products.store') }}" class="kg-card mb-5 grid gap-3 p-4 sm:grid-cols-3">
            @csrf
            <div>
                <label class="kg-label text-xs">Ürün</label>
                <select name="product_id" class="kg-field" required>
                    <option value="">Seçin</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label text-xs">Pazaryeri</label>
                <select name="marketplace" class="kg-field" required>
                    @foreach ($marketplaces as $marketplace)
                        <option value="{{ $marketplace->value }}">{{ $marketplace->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button class="kg-btn-primary">Eşle</button>
            </div>
        </form>
    @endcan

    <div data-bulk-root>
        @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
            <form method="POST" action="{{ route('admin.marketplace.products.bulk-retry') }}" id="bulk-retry-form" class="admin-bulk-bar admin-bulk-bar--sticky mb-3" data-bulk-bar>
                @csrf
                <span class="text-sm font-medium text-ink-600 tabular-nums" data-bulk-selected>0 seçili</span>
                <button class="kg-btn-secondary text-sm">Seçilenleri tekrar gönder</button>
            </form>
        @endcan

        <form method="GET" class="mb-4 flex flex-wrap gap-3">
            <select name="marketplace" class="kg-field">
                <option value="">Tüm pazaryerleri</option>
                @foreach ($marketplaces as $marketplace)
                    <option value="{{ $marketplace->value }}" @selected(request('marketplace') === $marketplace->value)>{{ $marketplace->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="kg-field">
                <option value="">Tüm durumlar</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button class="kg-btn-secondary">Filtrele</button>
        </form>

        <div class="kg-card overflow-hidden">
            <table class="kg-table kg-table-dense">
                <thead>
                    <tr>
                        @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                            <th class="w-8"><input type="checkbox" data-check-all aria-label="Tümünü seç"></th>
                        @endcan
                        <th>Ürün</th>
                        <th>Pazaryeri</th>
                        <th>Durum</th>
                        <th>Son fiyat / stok</th>
                        <th>Hata</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                <td>
                                    <input type="checkbox" name="ids[]" value="{{ $row->id }}" form="bulk-retry-form">
                                </td>
                            @endcan
                            <td>
                                @if ($row->product)
                                    <a href="{{ route('admin.products.edit', $row->product) }}" class="hover:underline">{{ $row->product->name }}</a>
                                    <div class="font-mono text-xs text-ink-500">{{ $row->product->sku }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $row->marketplace->label() }}</td>
                            <td>
                                <span class="kg-badge {{ $row->status->badgeClasses() }}">{{ $row->status->label() }}</span>
                            </td>
                            <td class="text-sm">{{ $row->last_price ?? '—' }} / {{ $row->last_stock ?? '—' }}</td>
                            <td class="max-w-xs truncate text-xs text-red-700">{{ $row->error_message }}</td>
                            <td class="space-x-2 whitespace-nowrap text-right">
                                @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                    <form method="POST" action="{{ route('admin.marketplace.products.push', $row) }}" class="inline">
                                        @csrf
                                        <button class="text-sm text-brand-600 hover:underline">Gönder</button>
                                    </form>
                                    @if ($row->status->needsFollowUp())
                                        <form method="POST" action="{{ route('admin.marketplace.products.retry', $row) }}" class="inline">
                                            @csrf
                                            <button class="text-sm text-ink-600 hover:underline">Tekrar</button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-ink-500">Eşlenmiş ürün yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
