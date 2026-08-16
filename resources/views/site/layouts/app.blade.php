<!DOCTYPE html>
<html lang="tr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        /** @var \App\Services\Seo\SeoDocument|null $seo */
        $seo = $seo ?? null;
        $faviconUrl = $faviconUrl ?? config('kosar.storefront.favicon_url');
        $analyticsEnabled = (bool) config('kosar.analytics.enabled') && filled(config('kosar.analytics.gtag_id'));
    @endphp
    <title>{{ $seo->title ?? $documentTitle ?? \App\Support\Storefront\Document::title() }}</title>
    <meta name="robots" content="{{ $seo->robots ?? $robots ?? 'index, follow' }}">
    @if (filled(config('kosar.seo.google_site_verification')))
        <meta name="google-site-verification" content="{{ config('kosar.seo.google_site_verification') }}">
    @endif
    @if ($seo?->description || ! empty($metaDescription))
        <meta name="description" content="{{ $seo->description ?? $metaDescription }}">
    @endif
    <link rel="canonical" href="{{ $seo->canonical ?? $canonical ?? url()->current() }}">
    @if ($seo?->previousUrl)
        <link rel="prev" href="{{ $seo->previousUrl }}">
    @endif
    @if ($seo?->nextUrl)
        <link rel="next" href="{{ $seo->nextUrl }}">
    @endif
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    @endif
    @if ($seo)
        <meta property="og:locale" content="{{ config('kosar.seo.locale') }}">
        <meta property="og:type" content="{{ $seo->ogType }}">
        <meta property="og:site_name" content="{{ config('kosar.site.organization_name') }}">
        <meta property="og:title" content="{{ $seo->ogTitle }}">
        @if ($seo->ogDescription)
            <meta property="og:description" content="{{ $seo->ogDescription }}">
        @endif
        <meta property="og:url" content="{{ $seo->canonical }}">
        @if ($seo->ogImage)
            <meta property="og:image" content="{{ $seo->ogImage }}">
            @if ($seo->ogImageWidth)
                <meta property="og:image:width" content="{{ $seo->ogImageWidth }}">
            @endif
            @if ($seo->ogImageHeight)
                <meta property="og:image:height" content="{{ $seo->ogImageHeight }}">
            @endif
            <meta property="og:image:alt" content="{{ $seo->ogTitle }}">
        @endif
        <meta name="twitter:card" content="{{ $seo->twitterCard ?: config('kosar.seo.twitter_card') }}">
        @php($twitterSite = trim((string) config('kosar.seo.twitter_site')))
        @if ($twitterSite !== '')
            <meta name="twitter:site" content="{{ str_starts_with($twitterSite, '@') ? $twitterSite : '@'.$twitterSite }}">
        @endif
        <meta name="twitter:title" content="{{ $seo->ogTitle }}">
        @if ($seo->ogDescription)
            <meta name="twitter:description" content="{{ $seo->ogDescription }}">
        @endif
        @if ($seo->ogImage)
            <meta name="twitter:image" content="{{ $seo->ogImage }}">
            <meta name="twitter:image:alt" content="{{ $seo->ogTitle }}">
        @endif
        <script type="application/ld+json">{!! $seo->jsonLd() !!}</script>
    @endif
    @stack('head')
    @if ($analyticsEnabled)
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){ dataLayer.push(arguments); }
            gtag('consent', 'default', {
                analytics_storage: 'denied',
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied'
            });
            window.kosarAnalytics = {
                gtag: @json(config('kosar.analytics.gtag_id')),
                ads: @json(config('kosar.analytics.ads_id'))
            };
        </script>
    @endif
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    <x-theme-tokens />
</head>
<body class="content-rounded flex min-h-full flex-col bg-white pb-16 font-sans lg:pb-0">
    @if (config('kosar.storefront.preview_active'))
        <div class="fixed bottom-3 left-1/2 z-[70] flex -translate-x-1/2 items-center gap-3 rounded-full bg-amber-500 px-4 py-2 text-xs font-semibold text-white shadow-lg">
            <span>Ayar önizleme (draft) — kaydetmeden vitrinde</span>
            <form method="POST" action="{{ route('admin.preview.stop') }}">
                @csrf
                <button type="submit" class="underline">Kapat</button>
            </form>
        </div>
    @endif
    <div class="site-top">
        @include('site.partials.announcement')

        <div class="page-content">
            @include('site.partials.header')

            <main class="main-content flex-1">
                @if (session('status'))
                    <div class="sf-wrap pt-4">
                        <p class="rounded-theme-base bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</p>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @include('site.partials.footer')
    @include('site.partials.mobile-bar')
    @include('site.partials.panels')
    @include('site.partials.cookie-banner')
    @yield('modals')

    @include('site.partials.joinchat')
</body>
</html>
