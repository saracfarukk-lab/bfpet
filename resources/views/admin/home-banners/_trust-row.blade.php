@php
    $block = is_array($block ?? null) ? $block : [];
@endphp
<div data-repeater-row class="grid gap-3 rounded-lg border border-ink-200 p-4 lg:grid-cols-2">
    <div>
        <label class="kg-label">Başlık</label>
        <input name="trust[{{ $index }}][title]" class="kg-field" value="{{ $block['title'] ?? '' }}">
    </div>
    <div>
        <label class="kg-label">İkon (webp)</label>
        <input name="trust[{{ $index }}][icon]" class="kg-field" value="{{ $block['icon'] ?? '' }}">
        <p class="mt-1 text-xs text-ink-500">Önerilen: 128×128 px (kare, şeffaf arka plan)</p>
    </div>
    <div class="lg:col-span-2">
        <label class="kg-label">Metin</label>
        <textarea name="trust[{{ $index }}][text]" rows="2" class="kg-field h-20">{{ $block['text'] ?? '' }}</textarea>
    </div>
    <div class="lg:col-span-2">
        <label class="kg-label">İkon fallback (png, opsiyonel)</label>
        <input name="trust[{{ $index }}][icon_fallback]" class="kg-field" value="{{ $block['icon_fallback'] ?? '' }}">
        <p class="mt-1 text-xs text-ink-500">Önerilen: 128×128 px PNG (webp desteklenmeyen tarayıcılar)</p>
    </div>
    <div class="lg:col-span-2">
        <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline">Kartı kaldır</button>
    </div>
</div>
