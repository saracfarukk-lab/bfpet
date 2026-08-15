@php $editing = $tag->exists; @endphp

<form method="POST" action="{{ $editing ? route('admin.product-tags.update', $tag) : route('admin.product-tags.store') }}"
      class="max-w-3xl space-y-5">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="kg-card space-y-5 p-6">
        <div>
            <label for="name" class="kg-label">Etiket adı</label>
            <input id="name" name="name" type="text" required maxlength="255"
                   value="{{ old('name', $tag->name) }}" class="kg-field">
            @error('name') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="kg-label">Slug</label>
            <input id="slug" name="slug" type="text" maxlength="255"
                   placeholder="Boş bırakılırsa addan üretilir"
                   value="{{ old('slug', $tag->slug) }}" class="kg-field">
            @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="kg-label">Açıklama</label>
            <textarea id="description" name="description" rows="4" maxlength="5000"
                      class="kg-field">{{ old('description', $tag->description) }}</textarea>
            @error('description') <p class="kg-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <x-admin.seo-fields :model="$tag" :previewPath="$editing ? $tag->url() : null"/>

    <div class="flex items-center gap-3">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.product-tags.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
