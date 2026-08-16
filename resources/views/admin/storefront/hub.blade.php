@extends('admin.layouts.app')

@section('title', 'Vitrin merkezi')

@section('content')
    <div class="admin-page-intro mb-5">
        <h2 class="text-lg font-semibold text-ink-900">Vitrin merkezi</h2>
        <p class="mt-1 max-w-2xl text-sm text-ink-500">
            Banner, menü, tema ve site ayarlarına tek giriş. Vitrin Blade şablonları buradan yeniden yazılmaz; mevcut yönetim ekranlarına gider.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($cards as $card)
            <a href="{{ $card['url'] }}" class="kg-card block p-5 transition hover:border-brand-300 hover:shadow-sm">
                <h3 class="text-base font-semibold text-ink-900">{{ $card['title'] }}</h3>
                <p class="mt-2 text-sm text-ink-500">{{ $card['detail'] }}</p>
                <span class="mt-4 inline-flex text-xs font-medium text-brand-600">Aç →</span>
            </a>
        @endforeach
    </div>

    <p class="mt-6 text-sm text-ink-500">
        <a href="/" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-600 hover:underline">Mağazayı yeni sekmede aç</a>
    </p>
@endsection
