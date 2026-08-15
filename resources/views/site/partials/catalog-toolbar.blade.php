@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $products */
    $filter = $filter ?? \App\Support\Storefront\CatalogFilter::fromRequest(request());
    $children = $children ?? collect();
    $priceMin = $priceMin ?? null;
    $showFilterButton = ($children->isNotEmpty() || ($priceMin ?? null) !== null);
@endphp
<div class="catalog-toolbar">
    <div class="catalog-toolbar-left">
        @if ($showFilterButton)
            <button type="button" data-panel-open="filters" class="catalog-filter-toggle lg:hidden">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                Filtrele
            </button>
        @endif
        <p class="text-sm text-gray-500">
            @if ($products->total() === 0)
                Eşleşen ürün yok.
            @elseif ($products->lastPage() === 1)
                {{ $products->total() }} sonucun tümü gösteriliyor
            @else
                {{ $products->firstItem() }}–{{ $products->lastItem() }} / {{ $products->total() }} ürün
            @endif
        </p>
    </div>
    <div class="catalog-toolbar-right">
        @include('site.partials.sort')
        <form method="get" class="flex items-center gap-2">
            @include('site.partials.filter-hidden', ['except' => ['per_page', 'page']])
            <label for="per_page" class="text-sm text-gray-500">Göster</label>
            <select id="per_page" name="per_page" onchange="this.form.submit()" class="h-10 rounded-[8px] border border-gray-200 bg-white px-3 text-sm">
                @foreach (\App\Support\Storefront\CatalogFilter::PER_PAGE as $size)
                    <option value="{{ $size }}" @selected($filter->perPage === $size)>{{ $size }} ürün</option>
                @endforeach
            </select>
        </form>
    </div>
</div>
