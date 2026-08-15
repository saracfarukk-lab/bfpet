@php
    $editing = $attribute->exists;
    $values = $editing ? $attribute->values->pluck('value')->implode("\n") : '';
@endphp

<form method="POST" action="{{ $editing ? route('admin.attributes.update', $attribute) : route('admin.attributes.store') }}"
      class="kg-card max-w-3xl space-y-5 p-6">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="kg-label">Özellik adı</label>
            <input id="name" name="name" type="text" required maxlength="255"
                   value="{{ old('name', $attribute->name) }}" class="kg-field">
            @error('name') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="kg-label">Slug</label>
            <input id="slug" name="slug" type="text" maxlength="255"
                   placeholder="Boş bırakılırsa addan üretilir"
                   value="{{ old('slug', $attribute->slug) }}" class="kg-field">
            @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="legacy_taxonomy" class="kg-label">WooCommerce taksonomisi</label>
            <input id="legacy_taxonomy" name="legacy_taxonomy" type="text" maxlength="120" placeholder="pa_renk"
                   value="{{ old('legacy_taxonomy', $attribute->legacy_taxonomy) }}" class="kg-field font-mono text-xs">
            <p class="mt-1 text-xs text-ink-500">Eski veriyle eşleşmesi için.</p>
            @error('legacy_taxonomy') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="type" class="kg-label">Tür</label>
            <select id="type" name="type" class="kg-field">
                @foreach (['select' => 'Liste', 'color' => 'Renk', 'text' => 'Serbest metin'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $attribute->type ?? 'select') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="position" class="kg-label">Sıra</label>
            <input id="position" name="position" type="number" min="0" max="65535"
                   value="{{ old('position', $attribute->position ?? 0) }}" class="kg-field">
        </div>
    </div>

    <div>
        <label for="values" class="kg-label">Değerler</label>
        <textarea id="values" name="values" rows="8" class="kg-field"
                  placeholder="Her satıra bir değer">{{ old('values', $values) }}</textarea>
        <p class="mt-1 text-xs text-ink-500">
            Her satır bir değerdir. Ürünlerde kullanılan bir değeri listeden çıkarsanız da silinmez.
        </p>
        @error('values') <p class="kg-error">{{ $message }}</p> @enderror
    </div>

    <div class="flex items-center gap-3 border-t border-ink-100 pt-5">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.attributes.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
