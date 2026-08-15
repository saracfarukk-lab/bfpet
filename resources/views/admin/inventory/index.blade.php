@extends('admin.layouts.app')

@section('title', 'Stok')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" class="kg-field max-w-xs" placeholder="Ürün veya SKU">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock'))>
            Kritik stok
        </label>
        <button class="kg-btn-secondary">Filtrele</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead><tr><th>Ürün</th><th>SKU</th><th>Stok</th><th>Rezerve</th><th>Düzelt</th></tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td class="font-mono text-xs">{{ $product->sku }}</td>
                        <td>{{ $product->stock_quantity }}</td>
                        <td>{{ $reservations[$product->id] ?? 0 }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="flex gap-2">
                                @csrf
                                <input type="number" name="quantity_change" class="kg-field w-24" placeholder="+/-">
                                <input type="text" name="note" class="kg-field w-40" placeholder="Not">
                                <button class="kg-btn-secondary">Uygula</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Kayıt yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>

    <h2 class="mt-10 text-base font-semibold">Son hareketler</h2>
    <ul class="mt-3 space-y-2 text-sm text-ink-600">
        @foreach ($movements as $movement)
            <li>{{ $movement->created_at?->format('d.m.Y H:i') }} · {{ $movement->product?->name }} · {{ $movement->quantity_change }} ({{ $movement->reason }})</li>
        @endforeach
    </ul>
@endsection
