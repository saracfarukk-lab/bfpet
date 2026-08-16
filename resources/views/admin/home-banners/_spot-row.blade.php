@php
    $spot = is_array($spot ?? null) ? $spot : [];
@endphp
<div data-repeater-row class="grid gap-3 rounded-lg border border-ink-200 p-4 lg:grid-cols-2">
    <div>
        <label class="kg-label">Başlık</label>
        <input name="spots[{{ $index }}][title]" class="kg-field" value="{{ $spot['title'] ?? '' }}">
    </div>
    <div>
        <label class="kg-label">Kategori slug</label>
        <input name="spots[{{ $index }}][slug]" class="kg-field" value="{{ $spot['slug'] ?? '' }}">
    </div>
    <div class="lg:col-span-2">
        <label class="kg-label">Metin</label>
        <textarea name="spots[{{ $index }}][text]" rows="2" class="kg-field h-20">{{ $spot['text'] ?? '' }}</textarea>
    </div>
    <div class="lg:col-span-2">
        <label class="kg-label">Görsel URL</label>
        <input name="spots[{{ $index }}][image]" class="kg-field" value="{{ $spot['image'] ?? '' }}">
        <p class="mt-1 text-xs text-ink-500">Önerilen: 1254×1254 px (1:1 kare)</p>
    </div>
    <div class="lg:col-span-2">
        <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline">Spotu kaldır</button>
    </div>
</div>
