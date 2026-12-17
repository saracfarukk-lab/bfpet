@extends('site.layouts.app')

@php
    $b2cBrands = (array) config('bfpet.b2c.brands', []);
    $listings = (array) config('bfpet.b2c.listings', []);
    $pawEnabled = $pawEnabled ?? true;
    $heroHeading = $heroHeading ?? 'Kedi ve köpekler için el yapımı oyuncak, kıyafet ve aksesuar';
    $heroText = $heroText ?? 'Her düğüm Türkiye’de, tek tek örülüyor.';
    $heroImage = $heroImage ?? '/images/home/banner-hero.jpg';
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ $heroImage }}" fetchpriority="high">
@endpush

@section('content')
    <section class="home-paw-stage">
        <div class="home-paw-hero">
            <div class="home-paw-hero__media" aria-hidden="true">
                <img src="{{ $heroImage }}" alt="" width="1440" height="740" fetchpriority="high" decoding="async">
            </div>
            <div class="home-paw-hero__overlay" aria-hidden="true"></div>
            <div class="sf-wrap home-paw-hero__copy">
                <h1 class="home-paw-hero__title">{{ $heroHeading }}</h1>
                <p class="home-paw-hero__text">{{ $heroText }}</p>
            </div>
        </div>
        @if ($pawEnabled)
            <div class="home-paw-schema home-paw-schema--overlap sf-wrap">
                @include('site.partials.paw-schema')
            </div>
        @endif
    </section>

    @include('site.partials.product-rail', [
        'products' => $lupoxProducts,
        'heading' => $b2cBrands['lupox']['heading'] ?? 'LUPOX Köpek Ürünleri',
        'moreUrl' => $lupoxUrl,
    ])

    @include('site.partials.product-rail', [
        'products' => $mynxProducts,
        'heading' => $b2cBrands['mynx']['heading'] ?? 'MYNX Kedi Ürünleri',
        'moreUrl' => $mynxUrl,
    ])

    @include('site.partials.product-rail', [
        'products' => $newProducts,
        'heading' => $listings['arrivals']['title'] ?? 'Yeni Gelenler',
        'moreUrl' => $listings['arrivals']['path'] ?? '/yeni-gelenler/',
        'anchor' => 'yeni-gelenler',
    ])

    @include('site.partials.product-rail', [
        'products' => $bestsellerProducts,
        'heading' => $listings['bestsellers']['title'] ?? 'Çok Satanlar',
        'moreUrl' => $listings['bestsellers']['path'] ?? '/cok-satanlar/',
    ])

    @if (($featuredCategories ?? collect())->isNotEmpty())
        <section class="sf-wrap py-10 lg:py-14">
            <h2 class="text-2xl font-medium text-gray-950">Öne Çıkan Kategoriler</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredCategories as $category)
                    <a href="{{ $category->url() }}" class="rounded-theme-base border border-gray-100 px-4 py-5 text-sm font-medium text-gray-900 hover:bg-gray-50">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @include('site.partials.product-rail', [
        'products' => $saleProducts,
        'heading' => $listings['campaigns']['title'] ?? 'Kampanyalar',
        'moreUrl' => $listings['campaigns']['path'] ?? '/kampanyalar/',
        'anchor' => 'kampanyalar',
    ])

    <div class="sf-wrap pb-10">
        @include('site.partials.trust')
    </div>
@endsection
