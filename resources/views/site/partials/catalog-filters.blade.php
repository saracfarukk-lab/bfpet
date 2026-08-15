@php
    /** @var \App\Support\Storefront\CatalogFilter $filter */
    $action = $action ?? url()->current();
    $idPrefix = $idPrefix ?? 'filter';
    $children = $children ?? collect();
@endphp
<form method="get" action="{{ $action }}" class="space-y-6">
    @include('site.partials.filter-hidden', ['except' => ['filter', 'min_price', 'max_price', 'page']])

    @if ($children->isNotEmpty())
        <fieldset>
            <legend class="text-sm font-medium text-gray-950">Vantilatör Modeli</legend>
            <ul class="mt-3 space-y-2">
                @foreach ($children as $child)
                    <li>
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="filter[]" value="{{ $child->slug }}"
                                   class="rounded border-gray-300"
                                   @checked(in_array($child->slug, $filter->categorySlugs, true))>
                            {{ $child->name }}
                        </label>
                    </li>
                @endforeach
            </ul>
        </fieldset>
    @endif

    @if ($priceMin !== null && $priceMax !== null && $priceMax > $priceMin)
        <fieldset>
            <legend class="text-sm font-medium text-gray-950">Fiyat</legend>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <label class="text-xs text-gray-500">
                    Min
                    <input type="number" name="min_price" min="0" step="1"
                           value="{{ $filter->minPrice !== null ? (int) $filter->minPrice : '' }}"
                           placeholder="{{ (int) $priceMin }}"
                           class="sf-field mt-1 h-10">
                </label>
                <label class="text-xs text-gray-500">
                    Maks
                    <input type="number" name="max_price" min="0" step="1"
                           value="{{ $filter->maxPrice !== null ? (int) $filter->maxPrice : '' }}"
                           placeholder="{{ (int) $priceMax }}"
                           class="sf-field mt-1 h-10">
                </label>
            </div>
        </fieldset>
    @endif

    <div class="flex flex-wrap gap-2">
        <button type="submit" class="sf-btn-primary px-4 text-sm">Ürünleri filtrele</button>
        @if ($filter->isNarrowed())
            <a href="{{ $action }}" class="sf-btn-secondary px-4 text-sm">Temizle</a>
        @endif
    </div>
</form>
