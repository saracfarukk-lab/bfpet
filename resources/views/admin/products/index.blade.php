@extends('admin.layouts.app')

@section('title', 'Ürünler')

@section('content')
    @php
        $filterQuery = request()->except('page');
        $baseQuery = request()->except('page', 'status');
        $lowStockActive = request()->boolean('low_stock');
    @endphp

    <div class="admin-page-intro mb-5">
        <h2 class="text-lg font-semibold text-ink-900">Ürünler</h2>
        <p class="mt-1 text-sm text-ink-500">
            Katalog listesi ·
            <span class="tabular-nums font-medium text-ink-700">{{ number_format($products->total(), 0, ',', '.') }}</span>
            kayıt
            @if ($hasActiveFilters)
                <span class="text-ink-400">· filtre aktif</span>
            @endif
        </p>
    </div>

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.products.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
            <span class="admin-status-chip__count">{{ $statusCounts['all'] ?? $products->total() }}</span>
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.products.index', array_merge($baseQuery, ['status' => $status->value])) }}"
               @class(['admin-status-chip', 'is-active' => request('status') === $status->value])>
                {{ $status->label() }}
                <span class="admin-status-chip__count">{{ $statusCounts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
        <a href="{{ route('admin.products.index', $lowStockActive
                ? request()->except('page', 'low_stock')
                : array_merge($filterQuery, ['low_stock' => 1])) }}"
           @class(['admin-status-chip', 'is-active' => $lowStockActive])>
            Kritik stok
            <span class="admin-status-chip__count">{{ $lowStockCount }}</span>
        </a>
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if ($lowStockActive)
                <input type="hidden" name="low_stock" value="1">
            @endif

            <div class="min-w-56 flex-1">
                <label for="q" class="kg-label text-xs">Ara</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Ad, SKU veya slug" class="kg-field">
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

            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if ($hasActiveFilters)
                <a href="{{ route('admin.products.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>

        <div class="admin-toolbar__actions">
            @can(\App\Support\Auth\Permissions::PRODUCTS_VIEW)
                <a href="{{ route('admin.products.export', request()->query()) }}" class="kg-btn-secondary">CSV dışa aktar</a>
            @endcan
            @can(\App\Support\Auth\Permissions::PRODUCTS_MANAGE)
                <a href="{{ route('admin.products.import') }}" class="kg-btn-secondary">CSV içe aktar</a>
                <a href="{{ route('admin.products.bulk-update') }}" class="kg-btn-secondary">Toplu güncelle</a>
                <a href="{{ route('admin.products.create') }}" class="kg-btn-primary">Yeni ürün</a>
            @endcan
        </div>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="admin-card-head mb-0 border-b border-ink-100 px-4 py-3 sm:px-5">
            <div>
                <h2 class="admin-card-title">Liste</h2>
                <p class="mt-0.5 text-xs text-ink-500">
                    {{ $products->firstItem() ? $products->firstItem().'–'.$products->lastItem() : '0' }}
                    / {{ number_format($products->total(), 0, ',', '.') }}
                </p>
            </div>
            @can(\App\Support\Auth\Permissions::PRODUCTS_MANAGE)
                <a href="{{ route('admin.products.create') }}" class="kg-btn-ghost text-xs">+ Hızlı ekle</a>
            @endcan
        </div>

        <div class="admin-table-wrap">
            <table class="kg-table kg-table-dense">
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
                        @php
                            $image = $product->featuredImage();
                            $isCritical = $product->manage_stock
                                && $product->low_stock_threshold !== null
                                && $product->stock_quantity <= $product->low_stock_threshold;
                            $isOut = $product->manage_stock && $product->stock_quantity <= 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="admin-product-thumb">
                                        @if ($image)
                                            <img src="{{ $image->url() }}" alt="" width="40" height="40" loading="lazy" class="h-full w-full object-cover">
                                        @else
                                            <span class="admin-product-thumb__empty" aria-hidden="true"></span>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}"
                                           class="block truncate font-medium text-ink-900 hover:text-brand-700">
                                            {{ $product->name }}
                                        </a>
                                        <p class="mt-0.5 truncate text-xs text-ink-500">
                                            {{ $product->brand?->name ?? 'Markasız' }}
                                            @if ($product->variations_count > 0)
                                                · {{ $product->variations_count }} varyasyon
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-mono text-xs text-ink-500 tabular-nums">{{ $product->sku ?? '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($product->isOnSale())
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-xs text-ink-400 line-through tabular-nums">{{ number_format((float) $product->regular_price, 2, ',', '.') }} ₺</span>
                                        <span class="font-semibold text-ink-900 tabular-nums">{{ number_format((float) $product->sale_price, 2, ',', '.') }} ₺</span>
                                        <span class="kg-badge w-fit bg-rose-50 text-rose-700">İndirim</span>
                                    </div>
                                @elseif ($product->regular_price !== null)
                                    <span class="font-medium text-ink-900 tabular-nums">{{ number_format((float) $product->regular_price, 2, ',', '.') }} ₺</span>
                                @else
                                    <span class="text-ink-400">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->manage_stock)
                                    <span @class([
                                        'kg-badge tabular-nums',
                                        'bg-red-100 text-red-700' => $isOut,
                                        'bg-amber-100 text-amber-800' => ! $isOut && $isCritical,
                                        'bg-ink-100 text-ink-700' => ! $isOut && ! $isCritical,
                                    ])>{{ $product->stock_quantity }}</span>
                                @else
                                    <span class="kg-badge bg-ink-100 text-ink-600">{{ $product->stock_status->label() }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="kg-badge {{ $product->status->badgeClasses() }}">{{ $product->status->label() }}</span>
                            </td>
                            <td>
                                <div class="admin-row-actions">
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                    @if ($product->status->isPubliclyVisible())
                                        <a href="{{ $product->url() }}" target="_blank" rel="noopener"
                                           class="kg-btn-ghost px-2 py-1 text-xs">Vitrin</a>
                                    @endif
                                    @can(\App\Support\Auth\Permissions::PRODUCTS_MANAGE)
                                        <form method="POST" action="{{ route('admin.products.duplicate', $product) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs">Kopyala</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline"
                                              data-confirm="{{ $product->name }} arşivlenecek. Onaylıyor musunuz?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50 hover:text-red-700">Arşivle</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="admin-empty py-12">
                                    <p class="font-medium text-ink-800">Ürün bulunamadı</p>
                                    <p class="mt-1 text-sm text-ink-500">
                                        @if ($hasActiveFilters)
                                            Filtreleri temizleyip yeniden deneyin.
                                        @else
                                            İlk ürünü ekleyerek kataloğu oluşturun.
                                        @endif
                                    </p>
                                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                                        @if ($hasActiveFilters)
                                            <a href="{{ route('admin.products.index') }}" class="kg-btn-secondary">Filtreleri temizle</a>
                                        @endif
                                        @can(\App\Support\Auth\Permissions::PRODUCTS_MANAGE)
                                            <a href="{{ route('admin.products.create') }}" class="kg-btn-primary">Yeni ürün</a>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection
