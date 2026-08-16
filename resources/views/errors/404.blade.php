@extends('site.layouts.app')

@php
    $documentTitle = 'Sayfa bulunamadı';
    $robots = 'noindex, follow';
    $shopUrl = config('kosar.storefront.shop_url', '/urun-kategori/vantilator/');
@endphp

@section('content')
    <div class="sf-wrap py-16 lg:py-24">
        <div class="mx-auto max-w-xl text-center">
            <p class="text-sm font-semibold tracking-wide text-gray-500 uppercase">404</p>
            <h1 class="mt-3 text-3xl font-medium tracking-tight text-gray-950 lg:text-4xl">
                Sayfa bulunamadı
            </h1>
            <p class="mt-4 text-sm leading-7 text-gray-600 lg:text-[15px]">
                Aradığınız sayfa taşınmış, kaldırılmış veya geçici olarak kullanılamıyor olabilir.
                Ana sayfadan veya ürün kategorilerinden devam edebilirsiniz.
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="/" class="sf-btn-primary">Ana sayfa</a>
                <a href="{{ $shopUrl }}" class="sf-btn-secondary">Ürünlere göz at</a>
                <a href="/iletisim/" class="sf-btn-secondary">İletişim</a>
            </div>
        </div>
    </div>
@endsection
