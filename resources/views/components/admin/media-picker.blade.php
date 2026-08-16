@props([
    'name',
    'label' => 'Görsel',
    'selected' => null,
    /** URL modunda mevcut yol (örn. /wp-content/uploads/...) */
    'selectedUrl' => null,
    /** id = medya ID kaydı; url = path/URL string (ayarlar vb.) */
    'valueMode' => 'id',
    'multiple' => false,
    'help' => null,
    /** @var array<int, string> Kayitli galeri ogeleri icin aninda silme URL'leri (form attribute). */
    'destroyUrls' => [],
])

@php
    $valueMode = in_array($valueMode, ['id', 'url'], true) ? $valueMode : 'id';

    if ($valueMode === 'url') {
        $url = old($name, $selectedUrl);
        $url = is_string($url) && $url !== '' ? $url : null;
        $ids = collect();
        $items = collect();
    } else {
        $url = null;
        $ids = collect($multiple ? (array) $selected : array_filter([$selected]))
            ->filter()
            ->map(fn ($id) => (int) $id);

        $items = $ids->isEmpty()
            ? collect()
            : \App\Models\Media::query()->whereKey($ids)->get()->sortBy(fn ($m) => $ids->search($m->id))->values();
    }

    $fieldId = 'media-'.\Illuminate\Support\Str::slug($name);
    $destroyUrls = collect($destroyUrls)->mapWithKeys(fn ($url, $id) => [(int) $id => $url]);
@endphp

<div data-media-picker
     data-multiple="{{ $multiple ? '1' : '0' }}"
     data-value-mode="{{ $valueMode }}"
     data-field="{{ $name }}">
    <span class="kg-label">{{ $label }}</span>

    <div data-media-selection class="mb-2 flex flex-wrap gap-2">
        @if ($valueMode === 'url' && $url)
            <figure data-media-item="url"
                    class="relative h-24 w-24 overflow-hidden rounded-lg border border-ink-200 bg-ink-50">
                <img src="{{ $url }}" alt="" class="h-full w-full object-contain">
                <input type="hidden" name="{{ $name }}" value="{{ $url }}">
                <button type="button" data-media-remove aria-label="Görseli kaldır"
                        class="absolute top-1 right-1 rounded bg-white/90 px-1.5 text-xs text-red-600 shadow-xs">×</button>
            </figure>
        @else
            @foreach ($items as $item)
                @php $destroyUrl = $destroyUrls->get($item->id); @endphp
                <figure data-media-item="{{ $item->id }}"
                        class="relative h-24 w-24 overflow-hidden rounded-lg border border-ink-200 bg-ink-50">
                    <img src="{{ $item->url() }}" alt="{{ $item->alt }}" class="h-full w-full object-cover">
                    <input type="hidden" name="{{ $multiple ? $name.'[]' : $name }}" value="{{ $item->id }}">
                    @if ($destroyUrl)
                        <button type="submit" form="media-destroy-{{ $item->id }}"
                                aria-label="Galeri görselini üründen çıkar"
                                onclick="return confirm('Bu galeri görseli üründen çıkarılsın mı? Medya kütüphanesinden silinmez.')"
                                class="absolute top-1 right-1 rounded bg-white/90 px-1.5 text-xs text-red-600 shadow-xs">×</button>
                    @else
                        <button type="button" data-media-remove aria-label="Görseli kaldır"
                                class="absolute top-1 right-1 rounded bg-white/90 px-1.5 text-xs text-red-600 shadow-xs">×</button>
                    @endif
                </figure>
            @endforeach
        @endif
    </div>

    @unless ($multiple)
        {{-- Secim temizlendiginde alanin bos gonderilmesi icin --}}
        <input type="hidden" name="{{ $name }}" value="" data-media-empty
               @if (($valueMode === 'url' && $url) || $items->isNotEmpty()) disabled @endif>
    @endunless

    <button type="button" data-media-open id="{{ $fieldId }}" class="kg-btn-secondary px-3 py-1.5 text-xs">
        @if ($valueMode === 'url')
            {{ $url ? 'Değiştir' : 'Görsel seç / yükle' }}
        @else
            {{ $items->isEmpty() ? 'Görsel seç' : ($multiple ? 'Görsel ekle' : 'Değiştir') }}
        @endif
    </button>

    @if ($help)
        <p class="mt-1 text-xs text-ink-500">{{ $help }}</p>
    @endif

    @error($name) <p class="kg-error">{{ $message }}</p> @enderror
</div>
