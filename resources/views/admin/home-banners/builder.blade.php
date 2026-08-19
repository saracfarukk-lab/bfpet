@extends('admin.layouts.app')

@section('title', 'Ana sayfa düzenleyici')

@section('content')
    <div class="admin-toolbar">
        <x-admin.page-intro class="mb-0" title="Ana sayfa düzenleyici" meta="Hero alanı, pati kategori şeması, ürün rayları ve güven kartlarını buradan yönetin." />
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.media.index') }}" class="kg-btn-secondary text-xs">Medya</a>
            <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary text-xs">Vitrini aç</a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.home-banners.save') }}" class="space-y-6">
        @csrf

        {{-- Hero --}}
        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Hero alanı</h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <div class="lg:col-span-2">
                    <label class="kg-label">Başlık</label>
                    <input name="hero_heading" class="kg-field" value="{{ old('hero_heading', $heroHeading) }}">
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Alt metin</label>
                    <input name="hero_text" class="kg-field" value="{{ old('hero_text', $heroText) }}">
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Arka plan görsel URL</label>
                    <input name="hero_image" class="kg-field" value="{{ old('hero_image', $heroImage) }}">
                    <p class="mt-1 text-xs text-ink-500">Önerilen: 1440×740 px. Boş bırakılırsa düz lacivert arka plan görünür.</p>
                </div>
            </div>
        </section>

        {{-- Pati şeması --}}
        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Pati kategori şeması</h2>
            <label class="flex items-center gap-3 text-sm text-ink-800">
                <input type="hidden" name="paw_enabled" value="0">
                <input type="checkbox" name="paw_enabled" value="1" class="rounded border-gray-300" @checked(old('paw_enabled', $pawEnabled))>
                Anasayfada pati kategori şemasını göster
            </label>
            <p class="text-xs text-ink-500">Kapatıldığında hero alanı tek başına görünür; şema gizlenir.</p>
        </section>

        {{-- Ürün rayları --}}
        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Ürün rayları başlıkları</h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <div>
                    <label class="kg-label">LUPOX rayı başlığı</label>
                    <input name="lupox_heading" class="kg-field" value="{{ old('lupox_heading', $lupoxHeading) }}">
                </div>
                <div>
                    <label class="kg-label">MYNX rayı başlığı</label>
                    <input name="mynx_heading" class="kg-field" value="{{ old('mynx_heading', $mynxHeading) }}">
                </div>
                <div>
                    <label class="kg-label">Yeni Gelenler başlığı</label>
                    <input name="arrivals_title" class="kg-field" value="{{ old('arrivals_title', $arrivalsTitle) }}">
                </div>
                <div>
                    <label class="kg-label">Çok Satanlar başlığı</label>
                    <input name="bestsellers_title" class="kg-field" value="{{ old('bestsellers_title', $bestsellersTitle) }}">
                </div>
                <div>
                    <label class="kg-label">Kampanyalar başlığı</label>
                    <input name="campaigns_title" class="kg-field" value="{{ old('campaigns_title', $campaignsTitle) }}">
                </div>
            </div>
        </section>

        {{-- Güven kartları --}}
        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Güven kartları</h2>
            <div id="trust-rows" class="space-y-3">
                @foreach ($trust as $i => $item)
                    <div class="grid gap-3 rounded-lg border border-gray-100 p-3 lg:grid-cols-4" data-trust-row>
                        <div>
                            <label class="kg-label">Başlık</label>
                            <input name="trust[{{ $i }}][title]" class="kg-field" value="{{ old("trust.{$i}.title", $item['title'] ?? '') }}">
                        </div>
                        <div>
                            <label class="kg-label">Açıklama</label>
                            <input name="trust[{{ $i }}][text]" class="kg-field" value="{{ old("trust.{$i}.text", $item['text'] ?? '') }}">
                        </div>
                        <div>
                            <label class="kg-label">İkon URL</label>
                            <input name="trust[{{ $i }}][icon]" class="kg-field" value="{{ old("trust.{$i}.icon", $item['icon'] ?? '') }}">
                        </div>
                        <div>
                            <label class="kg-label">İkon fallback</label>
                            <input name="trust[{{ $i }}][icon_fallback]" class="kg-field" value="{{ old("trust.{$i}.icon_fallback", $item['icon_fallback'] ?? '') }}">
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex justify-end gap-3 pb-8">
            <button type="submit" class="kg-btn-primary">Kaydet</button>
        </div>
    </form>
@endsection
