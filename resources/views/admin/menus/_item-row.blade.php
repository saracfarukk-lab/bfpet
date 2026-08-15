@php
    $label = old("items.{$index}.label", $item?->label);
    $link = old("items.{$index}.link", $item?->formLink());
    $target = old("items.{$index}.target", $item?->target ?? '_self');
    $parent = old("items.{$index}.parent_index", $parentIndex);
    $highlighted = old("items.{$index}.is_highlighted", $item?->is_highlighted ?? false);
@endphp

<div data-repeater-row class="grid gap-3 rounded-lg border border-ink-200 p-4 lg:grid-cols-12">
    @if ($item?->id)
        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
    @endif

    <div class="lg:col-span-3">
        <label class="kg-label text-xs">Etiket</label>
        <input name="items[{{ $index }}][label]" type="text" required maxlength="255" value="{{ $label }}" class="kg-field">
    </div>

    <div class="lg:col-span-4">
        <label class="kg-label text-xs">Bağlantı</label>
        <input name="items[{{ $index }}][link]" list="menu-link-targets-{{ $index }}" value="{{ $link }}"
               placeholder="/sayfa/ veya listeden seçin" class="kg-field">
        <datalist id="menu-link-targets-{{ $index }}">
            @foreach ($linkTargets as $group => $options)
                @foreach ($options as $value => $optionLabel)
                    <option value="{{ $value }}">{{ $group }} · {{ $optionLabel }}</option>
                @endforeach
            @endforeach
        </datalist>
    </div>

    <div class="lg:col-span-2">
        <label class="kg-label text-xs">Üst öğe no</label>
        <input name="items[{{ $index }}][parent_index]" type="number" min="0" value="{{ $parent }}" class="kg-field">
    </div>

    <div class="lg:col-span-2">
        <label class="kg-label text-xs">Hedef</label>
        <select name="items[{{ $index }}][target]" class="kg-field">
            <option value="_self" @selected($target === '_self')>Aynı sekme</option>
            <option value="_blank" @selected($target === '_blank')>Yeni sekme</option>
        </select>
    </div>

    <div class="flex items-end justify-between gap-2 lg:col-span-1">
        <label class="flex items-center gap-1 pb-2 text-xs text-ink-600" title="Vurgulu">
            <input type="hidden" name="items[{{ $index }}][is_highlighted]" value="0">
            <input type="checkbox" name="items[{{ $index }}][is_highlighted]" value="1" @checked($highlighted)
                   class="h-4 w-4 rounded border-ink-300 text-brand-600">
        </label>
        <button type="button" data-repeater-remove class="pb-2 text-xs text-red-600 hover:underline">Sil</button>
    </div>
</div>
