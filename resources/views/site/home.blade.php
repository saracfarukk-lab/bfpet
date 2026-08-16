@extends('site.layouts.app')

@php
    $home = config('kosar.storefront.home');
    $hero = $home['hero_banner'] ?? null;
    $promos = $home['promo_banners'] ?? [];
    $wide = $home['wide_banner'] ?? null;
@endphp

@push('head')
    @if ($hero)
        <link rel="preload" as="image" href="{{ $hero['image_mobile'] }}" media="(max-width: 767px)" fetchpriority="high">
        <link rel="preload" as="image" href="{{ $hero['image'] }}" media="(min-width: 768px)" fetchpriority="high">
    @endif
@endpush

@section('content')
    <p class="sr-only">{{ $home['usp'] }}</p>
    <p class="sr-only">{{ $home['consult'] }}</p>

    @if ($hero)
        <section class="sf-wrap -mt-2.5">
            <div class="home-hero group relative overflow-hidden rounded-theme-sm lg:rounded-theme-lg">
                <a href="{{ $hero['url'] }}" class="block" aria-label="{{ $hero['button'] }}">
                    <picture>
                        <source media="(min-width: 768px)" srcset="{{ $hero['image'] }}" width="{{ $hero['width'] }}" height="{{ $hero['height'] }}">
                        <img src="{{ $hero['image_mobile'] }}" alt="{{ $hero['alt'] }}" width="{{ $hero['width_mobile'] }}" height="{{ $hero['height_mobile'] }}" fetchpriority="high" decoding="async" class="block h-auto w-full">
                    </picture>
                    <span class="home-hero-btn">{{ $hero['button'] }}</span>
                </a>
                <h1 class="sr-only">{{ config('kosar.storefront.hero_heading') }}</h1>
            </div>
        </section>
    @else
        <h1 class="sr-only">{{ config('kosar.storefront.hero_heading') }}</h1>
    @endif

    @include('site.partials.product-rail', [
        'products' => $evProducts,
        'heading' => $home['ev_heading'],
    ])

    @if ($promos !== [])
        <section class="sf-wrap grid gap-[15px] py-4 lg:grid-cols-2">
            @foreach ($promos as $promo)
                <a href="{{ $promo['url'] }}" class="home-promo group" aria-label="{{ $promo['label'] }}">
                    <img src="{{ $promo['image'] }}" alt="{{ $promo['alt'] }}" width="1254" height="1254" loading="lazy" decoding="async">
                    @if ($promo['title'])
                        <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-8">
                            <span class="block max-w-md text-2xl font-bold tracking-tight text-white lg:text-[2.125rem]">{{ $promo['title'] }}</span>
                        </span>
                    @endif
                </a>
            @endforeach
        </section>
    @endif

    <section class="sf-wrap grid items-center gap-8 py-[70px] max-lg:py-8 lg:grid-cols-[minmax(0,1.64fr)_minmax(0,1fr)]">
        @if (! empty($home['story_image']))
            <div class="overflow-hidden rounded-theme-sm lg:rounded-theme-base">
                <img src="{{ $home['story_image'] }}" alt="{{ $home['story_image_alt'] }}" width="1024" height="576" loading="lazy" decoding="async" class="block h-auto w-full">
            </div>
        @endif
        <div>
            <h2 class="text-[1.875rem] font-medium tracking-tight text-gray-950 lg:text-[2.125rem]">{{ $home['story_title'] }}</h2>
            <p class="mt-4 text-sm leading-7 text-gray-600 lg:text-[15px]">{{ $home['story_text'] }}</p>
        </div>
    </section>

    @if ($wide)
        <section class="sf-wrap pb-4">
            <a href="{{ $wide['url'] }}" class="home-wide group">
                <picture>
                    <source media="(min-width: 768px)" srcset="{{ $wide['image'] }}" type="image/webp">
                    <img src="{{ $wide['image_mobile'] }}" alt="{{ $wide['alt'] }}" class="home-wide-media" width="1220" height="610" loading="lazy" decoding="async">
                </picture>
                <span class="home-wide-copy">
                    <span class="block text-sm tracking-wide text-gray-700">{{ $wide['kicker'] }}</span>
                    <span class="mt-1 block text-3xl font-bold tracking-tight text-gray-950 lg:text-5xl">{{ $wide['title'] }}</span>
                    <span class="home-wide-btn">{{ $wide['button'] }}</span>
                </span>
            </a>
        </section>
    @endif

    @include('site.partials.product-rail', [
        'products' => $sanayiProducts,
        'kicker' => $home['sanayi_kicker'],
        'heading' => $home['sanayi_heading'],
    ])

    @if ($spots->isNotEmpty())
        <section class="sf-wrap grid gap-6 py-10 lg:grid-cols-3 lg:gap-[15px] lg:py-5">
            @foreach ($spots as $spot)
                <a href="{{ $spot['category']->url() }}" class="group flex flex-col gap-3">
                    @if ($spot['image'])
                        <span class="overflow-hidden rounded-theme-sm lg:rounded-theme-base">
                            <img src="{{ $spot['image'] }}" alt="{{ $spot['title'] }}" width="1254" height="1254" loading="lazy" decoding="async" class="block h-auto w-full">
                        </span>
                    @endif
                    <h2 class="text-lg font-medium leading-snug text-gray-950">{{ $spot['title'] }}</h2>
                    <p class="text-sm leading-6 text-gray-600 opacity-75">{{ $spot['text'] }}</p>
                </a>
            @endforeach
        </section>
    @endif

    <section class="home-social">
        <div class="sf-wrap">
            <div class="home-social-intro">
                <h2 class="home-social-heading">{{ $home['testimonials_heading'] }}</h2>
                <p class="home-social-lead">{{ $home['testimonials_intro'] }}</p>
            </div>

            <div class="home-social-quotes">
                @foreach ($home['testimonials'] as $item)
                    <blockquote class="home-social-quote">
                        <p class="home-social-quote-text">{{ $item['quote'] }}</p>
                        <footer class="home-social-quote-author">{{ $item['author'] }}</footer>
                    </blockquote>
                @endforeach
            </div>

            <div class="home-social-stats">
                @foreach ($home['stats'] as $stat)
                    <div class="home-social-stat">
                        <p class="home-social-stat-value">{{ $stat['value'] }}</p>
                        <p class="home-social-stat-label">{{ $stat['label'] }}</p>
                        <p class="home-social-stat-text">{{ $stat['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('site.partials.product-rail', [
        'products' => $pickedProducts,
        'heading' => $home['remote_heading'],
    ])

    <div class="sf-wrap">
        @include('site.partials.trust')
    </div>
@endsection
