@php
    $editing = $post->exists;
    $selectedCategories = collect(old('categories', $editing ? $post->categories->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $selectedTags = collect(old('tags', $editing ? $post->tags->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp

<form method="POST" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}"
      class="grid gap-5 xl:grid-cols-3">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="space-y-5 xl:col-span-2">
        <div class="kg-card space-y-5 p-6">
            <div>
                <label for="title" class="kg-label">Başlık</label>
                <input id="title" name="title" type="text" required maxlength="255"
                       value="{{ old('title', $post->title) }}" class="kg-field">
                @error('title') <p class="kg-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="slug" class="kg-label">Slug</label>
                <input id="slug" name="slug" type="text" maxlength="255"
                       placeholder="Boş bırakılırsa başlıktan üretilir"
                       value="{{ old('slug', $post->slug) }}" class="kg-field">
                <p class="mt-1 text-xs text-ink-500">
                    Blog yazıları kök adresten yayınlanır: /slug/
                    @if ($editing) · şu an {{ $post->url() }} @endif
                </p>
                @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="excerpt" class="kg-label">Özet</label>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="2000" class="kg-field">{{ old('excerpt', $post->excerpt) }}</textarea>
            </div>

            <div>
                <label for="content" class="kg-label">İçerik</label>
                <textarea id="content" name="content" rows="18" class="kg-field font-mono text-xs">{{ old('content', $post->content) }}</textarea>
            </div>
        </div>

        <x-admin.seo-fields :model="$post" :previewPath="$editing ? $post->url() : null"/>
    </div>

    <div class="space-y-5">
        <div class="kg-card space-y-4 p-6">
            <div>
                <label for="status" class="kg-label">Durum</label>
                <select id="status" name="status" class="kg-field">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $post->status?->value ?? 'draft') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="published_at" class="kg-label">Yayın tarihi</label>
                <input id="published_at" name="published_at" type="datetime-local"
                       value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="kg-field">
            </div>
            <div>
                <label for="author_name" class="kg-label">Yazar adı</label>
                <input id="author_name" name="author_name" type="text" maxlength="255"
                       placeholder="{{ config('kosar.site.organization_name') }}"
                       value="{{ old('author_name', $post->author_name) }}" class="kg-field">
                <p class="mt-1 text-xs text-ink-500">Boşsa kurum adı kullanılır.</p>
            </div>
            <x-admin.media-picker name="featured_media_id" label="Kapak görseli"
                                  help="Önerilen: 1200×675 px (16:9) veya 1200×800 px. Blog kartı ve yazı üstünde."
                                  :selected="old('featured_media_id', $post->featured_media_id)"/>
        </div>

        <div class="kg-card space-y-3 p-6">
            <p class="text-sm font-semibold text-ink-900">Kategoriler</p>
            <div class="max-h-48 space-y-2 overflow-y-auto">
                @forelse ($categories as $category)
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                               @checked($selectedCategories->contains($category->id))
                               class="h-4 w-4 rounded border-ink-300 text-brand-600">
                        {{ $category->name }}
                    </label>
                @empty
                    <p class="text-xs text-ink-500">Önce blog kategorisi ekleyin.</p>
                @endforelse
            </div>
        </div>

        <div class="kg-card space-y-3 p-6">
            <p class="text-sm font-semibold text-ink-900">Etiketler</p>
            <div class="max-h-40 space-y-2 overflow-y-auto">
                @forelse ($tags as $tag)
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                               @checked($selectedTags->contains($tag->id))
                               class="h-4 w-4 rounded border-ink-300 text-brand-600">
                        {{ $tag->name }}
                    </label>
                @empty
                    <p class="text-xs text-ink-500">Etiket yok.</p>
                @endforelse
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
            <a href="{{ route('admin.posts.index') }}" class="kg-btn-secondary">Vazgeç</a>
        </div>
    </div>
</form>
