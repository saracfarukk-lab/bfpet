@php
    $i = $index;
    $name = is_array($row) ? ($row['custom_name'] ?? '') : ($row->custom_name ?? '');
    $values = is_array($row)
        ? ($row['custom_values'] ?? '')
        : implode("\n", $row->custom_values ?? []);
@endphp

<div data-repeater-row class="grid gap-3 rounded-lg border border-ink-200 p-4 sm:grid-cols-2">
    <div>
        <label class="kg-label text-xs">Özellik adı</label>
        <input name="attributes[{{ $i }}][custom_name]" type="text" maxlength="255"
               value="{{ $name }}" class="kg-field" @disabled(! $canWrite)>
    </div>
    <div>
        <label class="kg-label text-xs">Değerler (satır satır)</label>
        <textarea name="attributes[{{ $i }}][custom_values]" rows="2" class="kg-field" @disabled(! $canWrite)>{{ $values }}</textarea>
    </div>
    @if ($canWrite)
        <button type="button" data-repeater-remove class="text-xs text-red-600 hover:underline sm:col-span-2">Kaldır</button>
    @endif
</div>
