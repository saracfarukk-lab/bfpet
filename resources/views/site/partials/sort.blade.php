@php
    $options = [
        'featured' => 'Varsayılan sıralama',
        'newest' => 'En yeniye göre sırala',
        'price-asc' => 'Fiyata göre sırala: Düşükten yükseğe',
        'price-desc' => 'Fiyata göre sırala: Yüksekten düşüğe',
    ];
    if (! \App\Support\Dealer\DealerAccess::canSeePrices()) {
        unset($options['price-asc'], $options['price-desc']);
    }
    $filter = $filter ?? \App\Support\Storefront\CatalogFilter::fromRequest(request());
@endphp
<form method="get" class="flex flex-wrap items-center gap-2">
    @include('site.partials.filter-hidden', ['except' => ['sort', 'page']])
    <label for="sort" class="text-sm text-gray-500">Sırala</label>
    <select id="sort" name="sort" onchange="this.form.submit()" class="h-10 rounded-[8px] border border-gray-200 bg-white px-3 text-sm">
        @foreach ($options as $value => $label)
            <option value="{{ $value }}" @selected($filter->sort === $value)>{{ $label }}</option>
        @endforeach
    </select>
</form>
