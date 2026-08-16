@php
    $promo = is_array($promo ?? null) ? $promo : [];
@endphp
<div data-repeater-row class="grid gap-3 rounded-lg border border-ink-200 p-4 lg:grid-cols-2">
    <div>
        <label class="kg-label">Görsel URL</label>
        <input name="promos[{{ $index }}][image]" class="kg-field" value="{{ $promo['image'] ?? '' }}">
        <p class="mt-1 text-xs text-ink-500">Önerilen: 1254×1254 px (1:1 kare)</p>
    </div>
    <div>
        <label class="kg-label">Bağlantı</label>
        <input name="promos[{{ $index }}][url]" class="kg-field" value="{{ $promo['url'] ?? '' }}">
    </div>
    <div>
        <label class="kg-label">Etiket / buton</label>
        <input name="promos[{{ $index }}][label]" class="kg-field" value="{{ $promo['label'] ?? '' }}">
    </div>
    <div>
        <label class="kg-label">Başlık (opsiyonel)</label>
        <input name="promos[{{ $index }}][title]" class="kg-field" value="{{ $promo['title'] ?? '' }}">
    </div>
    <div class="lg:col-span-2">
        <label class="kg-label">Alt metin</label>
        <input name="promos[{{ $index }}][alt]" class="kg-field" value="{{ $promo['alt'] ?? '' }}">
    </div>
    <div class="lg:col-span-2">
        <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline">Kartı kaldır</button>
    </div>
</div>
