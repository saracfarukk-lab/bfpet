@extends('admin.layouts.app')
@section('title', 'Ana sayfa düzenleyici')
@section('content')
<form method="POST" action="{{ route('admin.home-banners.save') }}" class="space-y-6">
    @csrf
    <section class="kg-card space-y-3 p-5">
        <h2 class="font-semibold">Hero banner</h2>
        <div class="grid gap-3 lg:grid-cols-3">
            <div><label class="kg-label">Görsel URL</label><input name="hero_image" class="kg-field" value="{{ old('hero_image', $hero['image'] ?? '') }}"></div>
            <div><label class="kg-label">Bağlantı</label><input name="hero_url" class="kg-field" value="{{ old('hero_url', $hero['url'] ?? '') }}"></div>
            <div><label class="kg-label">Buton</label><input name="hero_button" class="kg-field" value="{{ old('hero_button', $hero['button'] ?? '') }}"></div>
        </div>
    </section>
    <section class="kg-card space-y-3 p-5">
        <h2 class="font-semibold">Geniş banner</h2>
        <div class="grid gap-3 lg:grid-cols-3">
            <div><label class="kg-label">Görsel</label><input name="wide_image" class="kg-field" value="{{ old('wide_image', $wide['image'] ?? '') }}"></div>
            <div><label class="kg-label">Başlık</label><input name="wide_title" class="kg-field" value="{{ old('wide_title', $wide['title'] ?? '') }}"></div>
            <div><label class="kg-label">Bağlantı</label><input name="wide_url" class="kg-field" value="{{ old('wide_url', $wide['url'] ?? '') }}"></div>
        </div>
    </section>
    <section class="kg-card space-y-3 p-5">
        <h2 class="font-semibold">Promo (1. kart)</h2>
        <div class="grid gap-3 lg:grid-cols-3">
            <div><label class="kg-label">Görsel</label><input name="promo_image" class="kg-field" value="{{ old('promo_image', $promo['image'] ?? '') }}"></div>
            <div><label class="kg-label">Bağlantı</label><input name="promo_url" class="kg-field" value="{{ old('promo_url', $promo['url'] ?? '') }}"></div>
            <div><label class="kg-label">Etiket</label><input name="promo_label" class="kg-field" value="{{ old('promo_label', $promo['label'] ?? '') }}"></div>
        </div>
    </section>
    <button class="kg-btn-primary">Kaydet</button>
</form>
@endsection
