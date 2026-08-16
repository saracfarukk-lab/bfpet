@php $editing = $brand->exists; @endphp

<form method="POST" action="{{ $editing ? route('admin.brands.update', $brand) : route('admin.brands.store') }}"
      class="max-w-3xl space-y-5">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="kg-card space-y-5 p-6">
        <div>
            <label for="name" class="kg-label">Marka adı</label>
            <input id="name" name="name" type="text" required maxlength="255"
                   value="{{ old('name', $brand->name) }}" class="kg-field">
            @error('name') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="kg-label">Slug</label>
            <input id="slug" name="slug" type="text" maxlength="255"
                   placeholder="Boş bırakılırsa marka adından üretilir"
                   value="{{ old('slug', $brand->slug) }}" class="kg-field">
            @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="kg-label">Açıklama</label>
            <textarea id="description" name="description" rows="4" maxlength="5000"
                      class="kg-field">{{ old('description', $brand->description) }}</textarea>
            @error('description') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <x-admin.media-picker name="logo_media_id" label="Logo"
                              help="Önerilen: 400×400 px PNG/SVG (kare veya yatay). Liste ve filtrelerde küçük gösterilir."
                              :selected="old('logo_media_id', $brand->logo_media_id)"/>

        <div>
            <label for="position" class="kg-label">Sıra</label>
            <input id="position" name="position" type="number" min="0" max="65535"
                   value="{{ old('position', $brand->position ?? 0) }}" class="kg-field max-w-32">
            @error('position') <p class="kg-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <x-admin.seo-fields :model="$brand"/>

    <div class="flex items-center gap-3">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.brands.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
