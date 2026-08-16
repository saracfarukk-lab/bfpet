@extends('admin.layouts.app')

@section('title', 'Ana sayfa düzenleyici')

@section('content')
    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-ink-900">Ana sayfa düzenleyici</h1>
            <p class="mt-1 max-w-2xl text-sm text-ink-500">
                Banner, hikâye, yorumlar, istatistikler ve güven kartlarını buradan yönetin.
                Görsel için <a href="{{ route('admin.media.index') }}" class="font-medium text-brand-700 underline">Medya</a> kütüphanesinden URL kopyalayıp yapıştırın.
                Her alanın altında önerilen piksel ölçüleri yazar.
            </p>
        </div>
        <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary text-xs">Vitrini aç</a>
    </div>

    <form method="POST" action="{{ route('admin.home-banners.save') }}" class="space-y-6">
        @csrf

        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Hero banner (slider)</h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <div>
                    <label class="kg-label">Masaüstü görsel URL</label>
                    <input name="hero[image]" class="kg-field" value="{{ old('hero.image', $hero['image'] ?? '') }}">
                    <p class="mt-1 text-xs text-ink-500">Önerilen: 1440×740 px</p>
                </div>
                <div>
                    <label class="kg-label">Mobil görsel URL</label>
                    <input name="hero[image_mobile]" class="kg-field" value="{{ old('hero.image_mobile', $hero['image_mobile'] ?? '') }}">
                    <p class="mt-1 text-xs text-ink-500">Önerilen: 1254×1254 px (1:1 kare)</p>
                </div>
                <div>
                    <label class="kg-label">Bağlantı</label>
                    <input name="hero[url]" class="kg-field" value="{{ old('hero.url', $hero['url'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Buton metni</label>
                    <input name="hero[button]" class="kg-field" value="{{ old('hero.button', $hero['button'] ?? '') }}">
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Alt metin</label>
                    <input name="hero[alt]" class="kg-field" value="{{ old('hero.alt', $hero['alt'] ?? '') }}">
                </div>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Geniş banner</h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <div>
                    <label class="kg-label">Masaüstü görsel</label>
                    <input name="wide[image]" class="kg-field" value="{{ old('wide.image', $wide['image'] ?? '') }}">
                    <p class="mt-1 text-xs text-ink-500">Önerilen: 1220×610 px (2:1)</p>
                </div>
                <div>
                    <label class="kg-label">Mobil görsel</label>
                    <input name="wide[image_mobile]" class="kg-field" value="{{ old('wide.image_mobile', $wide['image_mobile'] ?? '') }}">
                    <p class="mt-1 text-xs text-ink-500">Önerilen: 800×1000 px veya 1:1 kare</p>
                </div>
                <div>
                    <label class="kg-label">Üst etiket (kicker)</label>
                    <input name="wide[kicker]" class="kg-field" value="{{ old('wide.kicker', $wide['kicker'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Başlık</label>
                    <input name="wide[title]" class="kg-field" value="{{ old('wide.title', $wide['title'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Buton</label>
                    <input name="wide[button]" class="kg-field" value="{{ old('wide.button', $wide['button'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Bağlantı</label>
                    <input name="wide[url]" class="kg-field" value="{{ old('wide.url', $wide['url'] ?? '') }}">
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Alt metin</label>
                    <input name="wide[alt]" class="kg-field" value="{{ old('wide.alt', $wide['alt'] ?? '') }}">
                </div>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5" data-repeater data-next-index="{{ count(old('promos', $promos)) }}">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold text-ink-900">Promo kartları</h2>
                <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">Kart ekle</button>
            </div>
            <div data-repeater-list class="space-y-3">
                @foreach (old('promos', $promos) as $index => $promo)
                    @include('admin.home-banners._promo-row', ['index' => $index, 'promo' => $promo])
                @endforeach
            </div>
            <template>
                @include('admin.home-banners._promo-row', ['index' => '__INDEX__', 'promo' => []])
            </template>
        </section>

        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Hikâye bloğu</h2>
            <div class="grid gap-3 lg:grid-cols-2">
                <div>
                    <label class="kg-label">Başlık</label>
                    <input name="story[story_title]" class="kg-field" value="{{ old('story.story_title', $story['story_title'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Görsel URL</label>
                    <input name="story[story_image]" class="kg-field" value="{{ old('story.story_image', $story['story_image'] ?? '') }}">
                    <p class="mt-1 text-xs text-ink-500">Önerilen: 1024×576 px (16:9)</p>
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Metin</label>
                    <textarea name="story[story_text]" rows="3" class="kg-field h-24">{{ old('story.story_text', $story['story_text'] ?? '') }}</textarea>
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Görsel alt metni</label>
                    <input name="story[story_image_alt]" class="kg-field" value="{{ old('story.story_image_alt', $story['story_image_alt'] ?? '') }}">
                </div>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Bölüm başlıkları</h2>
            <div class="grid gap-3 lg:grid-cols-3">
                <div>
                    <label class="kg-label">Ev tipi ürün rayı</label>
                    <input name="ev_heading" class="kg-field" value="{{ old('ev_heading', $home['ev_heading'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Sanayi ürün rayı</label>
                    <input name="sanayi_heading" class="kg-field" value="{{ old('sanayi_heading', $home['sanayi_heading'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Kumandalı ray</label>
                    <input name="remote_heading" class="kg-field" value="{{ old('remote_heading', $home['remote_heading'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">USP (kargo notu)</label>
                    <input name="usp" class="kg-field" value="{{ old('usp', $home['usp'] ?? '') }}">
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Danışmanlık metni</label>
                    <input name="consult" class="kg-field" value="{{ old('consult', $home['consult'] ?? '') }}">
                </div>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5" data-repeater data-next-index="{{ count(old('spots', $spots)) }}">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-ink-900">Spot kartları (3’lü alan)</h2>
                    <p class="text-xs text-ink-500">Slug, kategori slug’ı olmalı (ör. ayakli-vantilator).</p>
                </div>
                <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">Spot ekle</button>
            </div>
            <div data-repeater-list class="space-y-3">
                @foreach (old('spots', $spots) as $index => $spot)
                    @include('admin.home-banners._spot-row', ['index' => $index, 'spot' => $spot])
                @endforeach
            </div>
            <template>
                @include('admin.home-banners._spot-row', ['index' => '__INDEX__', 'spot' => []])
            </template>
        </section>

        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold text-ink-900">Müşteri yorumları</h2>
            <div class="grid gap-3">
                <div>
                    <label class="kg-label">Başlık</label>
                    <input name="testimonials_heading" class="kg-field" value="{{ old('testimonials_heading', $home['testimonials_heading'] ?? '') }}">
                </div>
                <div>
                    <label class="kg-label">Giriş metni</label>
                    <textarea name="testimonials_intro" rows="2" class="kg-field h-20">{{ old('testimonials_intro', $home['testimonials_intro'] ?? '') }}</textarea>
                </div>
            </div>

            <div data-repeater data-next-index="{{ count(old('testimonials', $testimonials)) }}" class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-sm font-semibold text-ink-800">Yorumlar</h3>
                    <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">Yorum ekle</button>
                </div>
                <div data-repeater-list class="space-y-3">
                    @foreach (old('testimonials', $testimonials) as $index => $item)
                        @include('admin.home-banners._testimonial-row', ['index' => $index, 'item' => $item])
                    @endforeach
                </div>
                <template>
                    @include('admin.home-banners._testimonial-row', ['index' => '__INDEX__', 'item' => []])
                </template>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5" data-repeater data-next-index="{{ count(old('stats', $stats)) }}">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold text-ink-900">İstatistikler</h2>
                <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">İstatistik ekle</button>
            </div>
            <div data-repeater-list class="space-y-3">
                @foreach (old('stats', $stats) as $index => $stat)
                    @include('admin.home-banners._stat-row', ['index' => $index, 'stat' => $stat])
                @endforeach
            </div>
            <template>
                @include('admin.home-banners._stat-row', ['index' => '__INDEX__', 'stat' => []])
            </template>
        </section>

        <section class="kg-card space-y-4 p-5" data-repeater data-next-index="{{ count(old('trust', $trust)) }}">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-ink-900">Güven kartları (ikonlu)</h2>
                    <p class="text-xs text-ink-500">İkon için webp URL; fallback PNG opsiyonel.</p>
                </div>
                <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">Kart ekle</button>
            </div>
            <div data-repeater-list class="space-y-3">
                @foreach (old('trust', $trust) as $index => $block)
                    @include('admin.home-banners._trust-row', ['index' => $index, 'block' => $block])
                @endforeach
            </div>
            <template>
                @include('admin.home-banners._trust-row', ['index' => '__INDEX__', 'block' => []])
            </template>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.media.index') }}" class="kg-btn-secondary">Medya kütüphanesi</a>
        </div>
    </form>
@endsection
