@props(['model', 'previewPath' => null, 'score' => null])

@php
    /** @var \App\Models\SeoMeta $seo */
    $seo = $model->exists ? $model->seo() : new \App\Models\SeoMeta;
    $scoreData = $score;
@endphp

<details class="kg-card overflow-hidden" open>
    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 px-6 py-4 text-sm font-semibold text-ink-900">
        <span>
            SEO ayarları
            <span class="ml-2 font-normal text-ink-500">başlık, açıklama, canonical, robots</span>
        </span>
        @if (is_array($scoreData))
            <span class="kg-badge {{ match ($scoreData['tone'] ?? 'bad') {
                'ok' => 'bg-emerald-100 text-emerald-800',
                'warn' => 'bg-amber-100 text-amber-800',
                default => 'bg-red-100 text-red-700',
            } }}" data-seo-score-badge>
                SEO {{ (int) ($scoreData['score'] ?? 0) }}/100 · {{ $scoreData['grade'] ?? '' }}
            </span>
        @endif
    </summary>

    <div class="space-y-5 border-t border-ink-100 px-6 py-5">
        @if ($previewPath)
            <p class="text-xs text-ink-500">
                Adres: <span class="font-mono text-ink-700">{{ $previewPath }}</span>
            </p>
        @endif

        <div>
            <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                <label for="seo-title" class="kg-label mb-0">Meta başlık</label>
                <div class="flex gap-2">
                    <button type="button" class="text-xs text-brand-600 hover:underline" data-ai-meta>Meta öner</button>
                    <button type="button" class="text-xs text-ink-600 hover:underline" data-ai-meta-ai>AI meta</button>
                </div>
            </div>
            <input id="seo-title" name="seo[title]" type="text" maxlength="255"
                   value="{{ old('seo.title', $seo->title) }}" class="kg-field">
            <p class="mt-1 text-xs text-ink-500">Boş bırakılırsa içeriğin kendi başlığı kullanılır. 60 karaktere kadar önerilir.</p>
            @error('seo.title') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="seo-description" class="kg-label">Meta açıklama</label>
            <textarea id="seo-description" name="seo[description]" rows="3" maxlength="500"
                      class="kg-field">{{ old('seo.description', $seo->description) }}</textarea>
            <p class="mt-1 text-xs text-ink-500">155 karaktere kadar önerilir.</p>
            @error('seo.description') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="seo-canonical" class="kg-label">Canonical adres</label>
            <input id="seo-canonical" name="seo[canonical]" type="text" maxlength="500"
                   placeholder="Boş bırakılırsa sayfanın kendi adresi kullanılır"
                   value="{{ old('seo.canonical', $seo->canonical) }}" class="kg-field">
            @error('seo.canonical') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="hidden" name="seo[is_indexable]" value="0">
                <input type="checkbox" name="seo[is_indexable]" value="1"
                       @checked(old('seo.is_indexable', $seo->is_indexable ?? true))
                       class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                Arama motorları indeksleyebilir
            </label>

            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="hidden" name="seo[is_followable]" value="0">
                <input type="checkbox" name="seo[is_followable]" value="1"
                       @checked(old('seo.is_followable', $seo->is_followable ?? true))
                       class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                Bağlantılar takip edilebilir
            </label>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="seo-og-title" class="kg-label">Paylaşım başlığı (Open Graph)</label>
                <input id="seo-og-title" name="seo[og_title]" type="text" maxlength="255"
                       value="{{ old('seo.og_title', $seo->og_title) }}" class="kg-field">
            </div>

            <div>
                <label for="seo-breadcrumb" class="kg-label">Breadcrumb başlığı</label>
                <input id="seo-breadcrumb" name="seo[breadcrumb_title]" type="text" maxlength="255"
                       value="{{ old('seo.breadcrumb_title', $seo->breadcrumb_title) }}" class="kg-field">
            </div>
        </div>

        <div>
            <label for="seo-og-description" class="kg-label">Paylaşım açıklaması</label>
            <textarea id="seo-og-description" name="seo[og_description]" rows="2" maxlength="500"
                      class="kg-field">{{ old('seo.og_description', $seo->og_description) }}</textarea>
        </div>

        <x-admin.media-picker name="seo[og_image_media_id]" label="Paylaşım görseli"
                              help="Önerilen: 1200×630 px (1,91:1). Sosyal medya önizlemesi."
                              :selected="old('seo.og_image_media_id', $seo->og_image_media_id)"/>

        <div>
            <label for="seo-focus" class="kg-label">Odak anahtar kelime</label>
            <input id="seo-focus" name="seo[focus_keyword]" type="text" maxlength="255"
                   value="{{ old('seo.focus_keyword', $seo->focus_keyword) }}" class="kg-field max-w-sm">
        </div>
    </div>
</details>
