@extends('admin.layouts.app')

@section('title', 'Ürünler')

@section('content')
    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label for="q" class="kg-label text-xs">Ara</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Ad, SKU veya slug" class="kg-field">
        </div>

        <div>
            <label for="status" class="kg-label text-xs">Durum</label>
            <select id="status" name="status" class="kg-field">
                <option value="">Tümü</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="category" class="kg-label text-xs">Kategori</label>
            <select id="category" name="category" class="kg-field max-w-56">
                <option value="">Tümü</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>
                        {{ str_repeat('— ', $category->depth) }}{{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="brand" class="kg-label text-xs">Marka</label>
            <select id="brand" name="brand" class="kg-field max-w-44">
                <option value="">Tümü</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected((int) request('brand') === $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>

        <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
            <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock'))
                   class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
            Kritik stok
        </label>

        <button type="submit" class="kg-btn-secondary">Filtrele</button>
        <a href="{{ route('admin.products.index') }}" class="text-sm text-ink-500 hover:underline">Temizle</a>

        @can(\App\Support\Auth\Permissions::PRODUCTS_VIEW)
            <a href="{{ route('admin.products.export', request()->query()) }}" class="kg-btn-secondary ml-auto">CSV dışa aktar</a>
        @endcan
        @can(\App\Support\Auth\Permissions::PRODUCTS_MANAGE)
            <a href="{{ route('admin.products.bulk-update') }}" class="kg-btn-secondary">Toplu güncelle</a>
            <a href="{{ route('admin.products.create') }}" class="kg-btn-primary">Yeni ürün</a>
        @endcan
    </form>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th>SKU</th>
                        <th>Fiyat</th>
                        <th>Stok</th>
                        <th>Durum</th>
                        <th class="text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded border border-ink-200 bg-ink-50">
                                        @if ($image = $product->featuredImage())
                                            <img src="{{ $image->url() }}" alt="" class="h-full w-full object-cover">
                                        @else
                                            <span class="text-xs text-ink-400">—</span>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink-900">{{ $product->name }}</p>
                                        <p class="truncate text-xs text-ink-500">
                                            {{ $product->brand?->name }}
                                            @if ($product->variations_count > 0)
                                                · {{ $product->variations_count }} varyasyon
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="font-mono text-xs text-ink-500">{{ $product->sku ?? '—' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($product->isOnSale())
                                    <span class="text-ink-400 line-through">{{ number_format((float) $product->regular_price, 2, ',', '.') }} ₺</span>
                                    <span class="font-medium text-ink-900">{{ number_format((float) $product->sale_price, 2, ',', '.') }} ₺</span>
                                @elseif ($product->regular_price !== null)
                                    <span class="text-ink-900">{{ number_format((float) $product->regular_price, 2, ',', '.') }} ₺</span>
                                @else
                                    <span class="text-ink-400">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->manage_stock)
                                    <span @class([
                                        'font-medium',
                                        'text-red-600' => $product->stock_quantity <= 0,
                                        'text-amber-700' => $product->stock_quantity > 0
                                            && $product->low_stock_threshold !== null
                                            && $product->stock_quantity <= $product->low_stock_threshold,
                                        'text-ink-700' => $product->stock_quantity > 0
                                            && ($product->low_stock_threshold === null
                                                || $product->stock_quantity > $product->low_stock_threshold),
                                    ])>{{ $product->stock_quantity }}</span>
                                @else
                                    <span class="kg-badge bg-ink-100 text-ink-600">{{ $product->stock_status->label() }}</span>
                                @endif
                            </td>
                            <td><span class="kg-badge {{ $product->status->badgeClasses() }}">{{ $product->status->label() }}</span></td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>

                                    @can(\App\Support\Auth\Permissions::PRODUCTS_MANAGE)
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                              data-confirm="{{ $product->name }} arşivlenecek. Onaylıyor musunuz?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:underline">Arşivle</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-500">Ürün bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection
