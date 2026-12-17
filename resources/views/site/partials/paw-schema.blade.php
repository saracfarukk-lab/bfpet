@php
    $pawBrands = (array) config('bfpet.b2c.brands', []);
    $pawListings = (array) config('bfpet.b2c.listings', []);
    $pawLinks = array_values(array_filter([
        ['label' => $pawBrands['lupox']['heading'] ?? 'LUPOX Köpek Ürünleri', 'url' => $lupoxUrl ?? null],
        ['label' => $pawBrands['mynx']['heading'] ?? 'MYNX Kedi Ürünleri', 'url' => $mynxUrl ?? null],
        ['label' => $pawListings['arrivals']['title'] ?? 'Yeni Gelenler', 'url' => '#yeni-gelenler'],
        ['label' => $pawListings['campaigns']['title'] ?? 'Kampanyalar', 'url' => '#kampanyalar'],
    ], fn (array $link) => filled($link['url'])));
@endphp

@if ($pawLinks !== [])
    <nav class="home-paw-schema__grid" aria-label="Hızlı erişim">
        @foreach ($pawLinks as $link)
            <a href="{{ $link['url'] }}" class="home-paw-schema__item">
                <span class="home-paw-schema__icon" aria-hidden="true">🐾</span>
                <span>{{ $link['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
