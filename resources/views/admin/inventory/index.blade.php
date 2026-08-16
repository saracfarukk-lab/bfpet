@extends('admin.layouts.app')

@section('title', 'Stok')

@section('content')
    @php $lowStockActive = request()->boolean('low_stock'); @endphp

    <x-admin.page-intro title="Stok ve fiyat" :meta="'Envanter · '.number_format($products->total(), 0, ',', '.').' ürün'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.inventory.index', request()->except('page', 'low_stock')) }}"
           @class(['admin-status-chip', 'is-active' => ! $lowStockActive])>
            Tümü
        </a>
        <a href="{{ route('admin.inventory.index', array_merge(request()->except('page'), ['low_stock' => 1])) }}"
           @class(['admin-status-chip', 'is-active' => $lowStockActive])>
            Kritik stok
        </a>
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if ($lowStockActive)
                <input type="hidden" name="low_stock" value="1">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Ürün veya SKU">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || $lowStockActive)
                <a href="{{ route('admin.inventory.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.inventory.export', request()->query()) }}" class="kg-btn-secondary">CSV dışa aktar</a>
        </div>
    </div>

    <x-admin.list-card title="Stok listesi" :meta="$products->firstItem() ? $products->firstItem().'–'.$products->lastItem().' / '.number_format($products->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>SKU</th>
                    <th>Stok</th>
                    <th>Rezerve</th>
                    <th>Düzelt</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $product->name }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $product->sku }}</td>
                        <td class="tabular-nums">{{ $product->stock_quantity }}</td>
                        <td class="tabular-nums">{{ $reservations[$product->id] ?? 0 }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="flex flex-wrap gap-2">
                                @csrf
                                <input type="number" name="quantity_change" class="kg-field w-24" placeholder="+/-">
                                <input type="text" name="note" class="kg-field w-40" placeholder="Not">
                                <button class="kg-btn-secondary">Uygula</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Kayıt yok" description="Filtreleri temizleyip yeniden deneyin." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $products->links() }}</div>

    <section class="kg-card mt-6 overflow-hidden">
        <div class="admin-card-head mb-0 border-b border-ink-100 px-4 py-3 sm:px-5">
            <h2 class="admin-card-title">Son hareketler</h2>
        </div>
        <ul class="space-y-0 divide-y divide-ink-100 px-4 py-1 sm:px-5">
            @forelse ($movements as $movement)
                <li class="py-3 text-sm text-ink-600">
                    <span class="tabular-nums text-ink-400">{{ $movement->created_at?->format('d.m.Y H:i') }}</span>
                    · {{ $movement->product?->name }}
                    · <span class="font-medium text-ink-800">{{ $movement->quantity_change }}</span>
                    <span class="text-ink-400">({{ $movement->reason }})</span>
                </li>
            @empty
                <li class="admin-empty py-8">Hareket yok.</li>
            @endforelse
        </ul>
    </section>
@endsection
