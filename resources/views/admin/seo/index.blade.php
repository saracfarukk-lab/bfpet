@extends('admin.layouts.app')

@section('title', 'Meta ve Schema')

@section('content')
    <x-admin.page-intro title="Meta ve Schema" meta="Canonical, sitemap, robots ve pillar kuralları" />

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="kg-card p-6">
            <h2 class="text-base font-semibold text-ink-900">Canonical host</h2>
            <p class="mt-2 font-mono text-sm text-ink-600">{{ $canonicalHost }}</p>
            <p class="mt-3 text-sm text-ink-500">Title, canonical, Open Graph ve JSON-LD bu adresten üretilir. Yerel vitrin adresi ayrıdır.</p>
        </div>
        <div class="kg-card p-6">
            <h2 class="text-base font-semibold text-ink-900">Sitemap ve robots</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ url('/sitemap.xml') }}" class="text-brand-600 hover:underline" target="_blank" rel="noopener">sitemap.xml</a></li>
                <li><a href="{{ url('/robots.txt') }}" class="text-brand-600 hover:underline" target="_blank" rel="noopener">robots.txt</a></li>
                <li class="text-ink-500">Canlı adres: <span class="font-mono">{{ $sitemapUrl }}</span></li>
            </ul>
        </div>
        <div class="kg-card p-6">
            <h2 class="text-base font-semibold text-ink-900">Yönlendirmeler</h2>
            <p class="mt-2 text-sm text-ink-600">{{ $activeRedirectCount }} aktif / {{ $redirectCount }} toplam ({{ $legacyCount }} yerleşik kural)</p>
            <div class="mt-4 flex gap-3">
                <a href="{{ route('admin.redirects.index') }}" class="kg-btn-secondary">Listeye git</a>
                <form method="POST" action="{{ route('admin.redirects.sync') }}">
                    @csrf
                    <button type="submit" class="kg-btn-primary">Yerleşik kuralları senkronla</button>
                </form>
            </div>
        </div>
        <div class="kg-card p-6">
            <h2 class="text-base font-semibold text-ink-900">Pillar canonical</h2>
            <ul class="mt-3 space-y-1 font-mono text-xs text-ink-600">
                <li>/vantilator/ → {{ $pillar['vantilator_category'] }}</li>
                <li>/sanayi-tipi-vantilator/ → 301 {{ $pillar['sanayi_category'] }}</li>
            </ul>
            <p class="mt-3 text-sm text-ink-500">Gizli ikinci H1 üretilmez. Schema tek JSON-LD grafiğindedir.</p>
        </div>
        <div class="kg-card p-6 lg:col-span-2">
            <h2 class="text-base font-semibold text-ink-900">SEO geçiş karşılaştırması</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-ink-100 p-4">
                    <p class="text-xs text-ink-500">Canlı WordPress snapshot</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $liveSnapshotCount }} URL</p>
                    <p class="mt-1 text-xs text-ink-500">{{ $liveSnapshotAt ?: 'Henüz alınmadı' }}</p>
                </div>
                <div class="rounded-xl border border-ink-100 p-4">
                    <p class="text-xs text-ink-500">Laravel snapshot</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $laravelSnapshotCount }} URL</p>
                    <p class="mt-1 text-xs text-ink-500">{{ $laravelSnapshotAt ?: 'Henüz alınmadı' }}</p>
                </div>
            </div>
            <p class="mt-4 text-sm text-ink-500">
                Yayına çıkmadan önce <code>kosar:seo-snapshot</code> ile iki ortamı kaydedin ve
                <code>kosar:seo-compare</code> sonucunun başarılı olduğunu doğrulayın.
            </p>
        </div>
        <div class="kg-card p-6 lg:col-span-2">
            <h2 class="text-base font-semibold text-ink-900">Yayın özeti</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs text-ink-500">Yayındaki ürün</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $productCount }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-500">Title eksik ürün</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums {{ $productsMissingTitle > 0 ? 'text-amber-700' : 'text-ink-900' }}">{{ $productsMissingTitle }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-500">Barkod eksik ürün</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums {{ $productsMissingBarcode > 0 ? 'text-amber-700' : 'text-ink-900' }}">{{ $productsMissingBarcode }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-500">Yayındaki yazı / title eksik</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $postCount }} / {{ $postsMissingTitle }}</dd>
                </div>
            </dl>
            <p class="mt-4 text-sm {{ $magazaRedirect ? 'text-ink-500' : 'text-amber-700' }}">
                @if ($magazaRedirect)
                    /magaza/ aktif 301 ile /urun-kategori/vantilator/ adresine gider.
                @else
                    /magaza/ yönlendirmesi yok. Yerleşik kuralları senkronlayın; aksi halde 404 üretir.
                @endif
            </p>
        </div>
    </div>
@endsection
