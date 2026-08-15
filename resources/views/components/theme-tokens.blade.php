@php
    $theme = \App\Support\ThemeSettings::effective(request());
    $themeCss = \App\Support\ThemeSettings::sanitizeCustomCss($theme['custom_css'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="{{ \App\Support\ThemeSettings::googleFontsUrl($theme) }}" rel="stylesheet">
<style id="kg-theme-tokens">
    :root { {!! \App\Support\ThemeSettings::inlineStyle($theme) !!} }
    @if ($themeCss !== '')
        {!! $themeCss !!}
    @endif
</style>
@if (! empty($theme['preview']))
    <div class="fixed bottom-3 left-1/2 z-[70] -translate-x-1/2 rounded-full bg-amber-500 px-4 py-2 text-xs font-semibold text-white shadow-lg">
        Tema önizleme (cookie) — panelden yayınlayın veya kapatın
    </div>
@endif
