@php $editing = $page->exists; @endphp

<form method="POST" action="{{ $editing ? route('admin.pages.update', $page) : route('admin.pages.store') }}"
      class="max-w-4xl space-y-5">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="kg-card space-y-5 p-6">
        <div>
            <label for="title" class="kg-label">Başlık</label>
            <input id="title" name="title" type="text" required maxlength="255"
                   value="{{ old('title', $page->title) }}" class="kg-field">
            @error('title') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="slug" class="kg-label">Slug</label>
                <input id="slug" name="slug" type="text" maxlength="255"
                       placeholder="Boş bırakılırsa başlıktan üretilir"
                       value="{{ old('slug', $page->slug) }}" class="kg-field">
                @if ($editing)
                    <p class="mt-1 text-xs text-amber-700">Adres değişirse eski yol için 301 ekleyin. Şu an: {{ $page->url() }}</p>
                @endif
                @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="parent_id" class="kg-label">Üst sayfa</label>
                <select id="parent_id" name="parent_id" class="kg-field">
                    <option value="">— Kök sayfa —</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((int) old('parent_id', $page->parent_id) === $parent->id)>
                            {{ $parent->title }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id') <p class="kg-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <label for="status" class="kg-label">Durum</label>
                <select id="status" name="status" class="kg-field">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $page->status?->value ?? 'draft') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="template" class="kg-label">Şablon</label>
                <select id="template" name="template" class="kg-field">
                    @foreach (['default' => 'Varsayılan', 'full-width' => 'Tam genişlik', 'landing' => 'Açılış', 'legal' => 'Yasal'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('template', $page->template ?? 'default') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="position" class="kg-label">Sıra</label>
                <input id="position" name="position" type="number" min="0"
                       value="{{ old('position', $page->position ?? 0) }}" class="kg-field">
            </div>
        </div>

        <div>
            <label for="excerpt" class="kg-label">Özet</label>
            <textarea id="excerpt" name="excerpt" rows="2" maxlength="2000" class="kg-field">{{ old('excerpt', $page->excerpt) }}</textarea>
        </div>

        <div>
            <label for="content" class="kg-label">İçerik</label>
            <textarea id="content" name="content" rows="16" class="kg-field font-mono text-xs">{{ old('content', $page->content) }}</textarea>
        </div>

        <div>
            <label for="published_at" class="kg-label">Yayın tarihi</label>
            <input id="published_at" name="published_at" type="datetime-local"
                   value="{{ old('published_at', $page->published_at?->format('Y-m-d\TH:i')) }}" class="kg-field max-w-xs">
        </div>

        <x-admin.media-picker name="featured_media_id" label="Kapak görseli"
                              help="Önerilen: 1200×675 px (16:9). Sayfa paylaşımı ve kapak için."
                              :selected="old('featured_media_id', $page->featured_media_id)"/>
    </div>

    <x-admin.seo-fields :model="$page" :previewPath="$editing ? $page->url() : null"/>

    <div class="flex items-center gap-3">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.pages.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
