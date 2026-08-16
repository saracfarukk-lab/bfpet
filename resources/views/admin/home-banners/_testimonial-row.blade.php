@php
    $item = is_array($item ?? null) ? $item : [];
@endphp
<div data-repeater-row class="space-y-2 rounded-lg border border-ink-200 p-4">
    <div>
        <label class="kg-label">Yorum</label>
        <textarea name="testimonials[{{ $index }}][quote]" rows="3" class="kg-field h-24">{{ $item['quote'] ?? '' }}</textarea>
    </div>
    <div>
        <label class="kg-label">Yazar</label>
        <input name="testimonials[{{ $index }}][author]" class="kg-field" value="{{ $item['author'] ?? '' }}">
    </div>
    <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline">Yorumu kaldır</button>
</div>
