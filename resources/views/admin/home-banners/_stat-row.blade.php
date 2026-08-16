@php
    $stat = is_array($stat ?? null) ? $stat : [];
@endphp
<div data-repeater-row class="grid gap-3 rounded-lg border border-ink-200 p-4 lg:grid-cols-3">
    <div>
        <label class="kg-label">Değer (örn. 1.5k)</label>
        <input name="stats[{{ $index }}][value]" class="kg-field" value="{{ $stat['value'] ?? '' }}">
    </div>
    <div class="lg:col-span-2">
        <label class="kg-label">Etiket</label>
        <input name="stats[{{ $index }}][label]" class="kg-field" value="{{ $stat['label'] ?? '' }}">
    </div>
    <div class="lg:col-span-3">
        <label class="kg-label">Açıklama</label>
        <textarea name="stats[{{ $index }}][text]" rows="2" class="kg-field h-20">{{ $stat['text'] ?? '' }}</textarea>
    </div>
    <div class="lg:col-span-3">
        <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline">İstatistiği kaldır</button>
    </div>
</div>
