@php $editing = $category->exists; @endphp

<form method="POST"
      action="{{ $editing ? route('admin.product-categories.update', $category) : route('admin.product-categories.store') }}"
      class="max-w-3xl space-y-5">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="kg-card space-y-5 p-6">
        <div>
            <label for="name" class="kg-label">Kategori adı</label>
            <input id="name" name="name" type="text" required maxlength="255"
                   value="{{ old('name', $category->name) }}" class="kg-field">
            @error('name') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="slug" class="kg-label">Slug</label>
                <input id="slug" name="slug" type="text" maxlength="255"
                       placeholder="Boş bırakılırsa addan üretilir"
                       value="{{ old('slug', $category->slug) }}" class="kg-field">
                @if ($editing)
                    <p class="mt-1 text-xs text-amber-700">
                        Slug değiştirilirse mevcut adres kırılır; eski adres için 301 yönlendirme ekleyin.
                    </p>
                @endif
                @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="parent_id" class="kg-label">Üst kategori</label>
                <select id="parent_id" name="parent_id" class="kg-field">
                    <option value="">— Kök kategori —</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}"
                                @selected((int) old('parent_id', $category->parent_id) === $parent->id)>
                            {{ str_repeat('— ', $parent->depth) }}{{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id') <p class="kg-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="heading" class="kg-label">Sayfa başlığı (H1)</label>
            <input id="heading" name="heading" type="text" maxlength="255"
                   placeholder="Boş bırakılırsa kategori adı kullanılır"
                   value="{{ old('heading', $category->heading) }}" class="kg-field">
            <p class="mt-1 text-xs text-ink-500">Sayfada yalnızca tek bir H1 yayınlanır.</p>
            @error('heading') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="kg-label">Kısa açıklama</label>
            <textarea id="description" name="description" rows="3" maxlength="5000"
                      class="kg-field">{{ old('description', $category->description) }}</textarea>
            <p class="mt-1 text-xs text-ink-500">Ürün listesinin üstünde görünür.</p>
            @error('description') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="long_description" class="kg-label">Uzun SEO içeriği</label>
            <textarea id="long_description" name="long_description" rows="10"
                      class="kg-field font-mono text-xs">{{ old('long_description', $category->long_description) }}</textarea>
            <p class="mt-1 text-xs text-ink-500">Ürün listesinin <strong>altında</strong> yayınlanır. HTML kullanılabilir.</p>
            @error('long_description') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <x-admin.media-picker name="image_media_id" label="Kategori görseli"
                              help="Önerilen: 800×800 px (1:1) veya 1200×800 px. Kategori listelerinde kullanılır."
                              :selected="old('image_media_id', $category->image_media_id)"/>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="position" class="kg-label">Sıra</label>
                <input id="position" name="position" type="number" min="0" max="65535"
                       value="{{ old('position', $category->position ?? 0) }}" class="kg-field max-w-32">
            </div>

            <label class="flex items-center gap-2 self-end pb-2 text-sm text-ink-700">
                <input type="hidden" name="is_visible" value="0">
                <input type="checkbox" name="is_visible" value="1"
                       @checked(old('is_visible', $category->is_visible ?? true))
                       class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                Mağazada görünür
            </label>
        </div>
    </div>

    <x-admin.seo-fields :model="$category" :previewPath="$editing ? $category->url() : null"/>

    <div class="flex items-center gap-3">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.product-categories.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
