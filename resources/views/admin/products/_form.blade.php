@php
    $editing = $product->exists;
    $canWrite = auth()->user()->hasPermission(\App\Support\Auth\Permissions::PRODUCTS_MANAGE);
    $selectedCategories = collect(old('categories', $editing ? $product->categories->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $selectedTags = collect(old('tags', $editing ? $product->tags->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    $faqRows = old('faq', $editing ? ($product->faq ?? []) : []);
    $submittedAttributes = old('attributes');
    $customAttributes = is_array($submittedAttributes)
        ? collect($submittedAttributes)->filter(fn (array $row): bool => blank($row['attribute_id'] ?? null))->values()
        : ($editing ? $product->productAttributes->whereNull('attribute_id')->values() : collect());
    $existingByAttribute = $editing
        ? $product->productAttributes->whereNotNull('attribute_id')->keyBy('attribute_id')
        : collect();
@endphp

@if ($editing)
    <div class="mb-5 flex flex-wrap items-center gap-3 text-sm">
        <span class="font-mono text-ink-500">{{ $product->url() }}</span>
        @if ($product->type->hasVariations())
            <a href="{{ route('admin.products.variations.index', $product) }}" class="kg-btn-secondary px-3 py-1.5 text-xs">
                Varyasyonlar ({{ $product->variations->count() }})
            </a>
        @endif
    </div>
@endif

<form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
      class="space-y-5"
      data-ai-form
      data-ai-type="product"
      data-ai-entity="products"
      data-ai-id="{{ $product->id }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <div class="kg-card space-y-5 p-6">
                <div>
                    <label for="name" class="kg-label">Ürün adı</label>
                    <input id="name" name="name" type="text" required maxlength="255"
                           value="{{ old('name', $product->name) }}" class="kg-field" @disabled(! $canWrite)>
                    @error('name') <p class="kg-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label for="slug" class="kg-label mb-0">Slug</label>
                            @if ($canWrite)
                                <button type="button" class="text-xs text-brand-600 hover:underline" data-ai-slug>Slug üret</button>
                            @endif
                        </div>
                        <input id="slug" name="slug" type="text" maxlength="255"
                               placeholder="Boş bırakılırsa addan üretilir"
                               value="{{ old('slug', $product->slug) }}" class="kg-field" @disabled(! $canWrite)>
                        @if ($editing)
                            <p class="mt-1 text-xs text-amber-700">Slug değişirse /urun/{{ $product->slug }}/ için 301 ekleyin.</p>
                        @endif
                        @error('slug') <p class="kg-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="sku" class="kg-label">SKU</label>
                        <input id="sku" name="sku" type="text" maxlength="120"
                               value="{{ old('sku', $product->sku) }}" class="kg-field font-mono" @disabled(! $canWrite)>
                        @error('sku') <p class="kg-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <label for="short_description" class="kg-label mb-0">Kısa açıklama</label>
                        @if ($canWrite)
                            <button type="button" class="text-xs text-brand-600 hover:underline" data-ai-generate="short_description">AI kısa açıklama</button>
                        @endif
                    </div>
                    <textarea id="short_description" name="short_description" rows="3" maxlength="2000"
                              class="kg-field" @disabled(! $canWrite)>{{ old('short_description', $product->short_description) }}</textarea>
                </div>

                <div>
                    <label for="description" class="kg-label">Açıklama</label>
                    <textarea id="description" name="description" rows="12"
                              class="kg-field font-mono text-xs" @disabled(! $canWrite)>{{ old('description', $product->description) }}</textarea>
                    <p class="mt-1 text-xs text-ink-500">HTML kullanılabilir.</p>
                </div>
            </div>

            <div class="kg-card space-y-5 p-6">
                <h2 class="text-sm font-semibold text-ink-900">Fiyat ve stok</h2>

                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="regular_price" class="kg-label">Normal fiyat (₺)</label>
                        <input id="regular_price" name="regular_price" type="number" min="0" step="0.01"
                               value="{{ old('regular_price', $product->regular_price) }}" class="kg-field" @disabled(! $canWrite)>
                        @error('regular_price') <p class="kg-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="sale_price" class="kg-label">İndirimli fiyat</label>
                        <input id="sale_price" name="sale_price" type="number" min="0" step="0.01"
                               value="{{ old('sale_price', $product->sale_price) }}" class="kg-field" @disabled(! $canWrite)>
                        @error('sale_price') <p class="kg-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cost_price" class="kg-label">Maliyet</label>
                        <input id="cost_price" name="cost_price" type="number" min="0" step="0.01"
                               value="{{ old('cost_price', $product->cost_price) }}" class="kg-field" @disabled(! $canWrite)>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="sale_starts_at" class="kg-label">İndirim başlangıcı</label>
                        <input id="sale_starts_at" name="sale_starts_at" type="datetime-local"
                               value="{{ old('sale_starts_at', $product->sale_starts_at?->format('Y-m-d\TH:i')) }}"
                               class="kg-field" @disabled(! $canWrite)>
                    </div>
                    <div>
                        <label for="sale_ends_at" class="kg-label">İndirim bitişi</label>
                        <input id="sale_ends_at" name="sale_ends_at" type="datetime-local"
                               value="{{ old('sale_ends_at', $product->sale_ends_at?->format('Y-m-d\TH:i')) }}"
                               class="kg-field" @disabled(! $canWrite)>
                        @error('sale_ends_at') <p class="kg-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-4">
                    <div>
                        <label for="tax_rate" class="kg-label">KDV (%)</label>
                        <input id="tax_rate" name="tax_rate" type="number" min="0" max="100"
                               value="{{ old('tax_rate', $product->tax_rate ?? 20) }}" class="kg-field" @disabled(! $canWrite)>
                    </div>
                    <div>
                        <label for="stock_quantity" class="kg-label">Stok adedi</label>
                        <input id="stock_quantity" name="stock_quantity" type="number"
                               value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}" class="kg-field" @disabled(! $canWrite)>
                    </div>
                    <div>
                        <label for="low_stock_threshold" class="kg-label">Kritik eşik</label>
                        <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0"
                               value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" class="kg-field" @disabled(! $canWrite)>
                    </div>
                    <div>
                        <label for="stock_status" class="kg-label">Stok durumu</label>
                        <select id="stock_status" name="stock_status" class="kg-field" @disabled(! $canWrite)>
                            @foreach ($stockStatuses as $status)
                                <option value="{{ $status->value }}" @selected(old('stock_status', $product->stock_status?->value ?? 'instock') === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap gap-5">
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="hidden" name="manage_stock" value="0">
                        <input type="checkbox" name="manage_stock" value="1"
                               @checked(old('manage_stock', $product->manage_stock ?? true)) @disabled(! $canWrite)
                               class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                        Stok takip et
                    </label>
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="hidden" name="allow_backorders" value="0">
                        <input type="checkbox" name="allow_backorders" value="1"
                               @checked(old('allow_backorders', $product->allow_backorders ?? false)) @disabled(! $canWrite)
                               class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                        Stok bitince de sat
                    </label>
                </div>

                @if ($editing)
                    <div>
                        <label for="stock_note" class="kg-label">Stok düzeltme notu</label>
                        <input id="stock_note" name="stock_note" type="text" maxlength="255"
                               placeholder="Stok adedi değişirse hareket kaydına yazılır"
                               class="kg-field" @disabled(! $canWrite)>
                    </div>
                @endif
            </div>

            <div class="kg-card space-y-5 p-6">
                <h2 class="text-sm font-semibold text-ink-900">Özellikler</h2>
                <p class="text-xs text-ink-500">İşaretlenmeyen özellikler ürüne bağlanmaz. Varyasyon için kullanılanlar ayrıca işaretlenir.</p>

                @foreach ($attributes as $attribute)
                    @php
                        $existing = $existingByAttribute->get($attribute->id);
                        $selectedValues = collect(old("attributes.{$loop->index}.values", $existing?->values->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
                    @endphp
                    <fieldset class="rounded-lg border border-ink-200 p-4">
                        <legend class="px-1 text-sm font-medium text-ink-800">{{ $attribute->name }}</legend>
                        <input type="hidden" name="attributes[{{ $loop->index }}][attribute_id]" value="{{ $attribute->id }}">

                        <div class="flex flex-wrap gap-3">
                            @forelse ($attribute->values as $value)
                                <label class="flex items-center gap-2 text-sm text-ink-700">
                                    <input type="checkbox" name="attributes[{{ $loop->index }}][values][]" value="{{ $value->id }}"
                                           @checked($selectedValues->contains($value->id)) @disabled(! $canWrite)
                                           class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                                    {{ $value->value }}
                                </label>
                            @empty
                                <p class="text-xs text-ink-500">Bu özelliğin henüz değeri yok.</p>
                            @endforelse
                        </div>

                        <div class="mt-3 flex flex-wrap gap-4">
                            <label class="flex items-center gap-2 text-xs text-ink-600">
                                <input type="hidden" name="attributes[{{ $loop->index }}][is_visible]" value="0">
                                <input type="checkbox" name="attributes[{{ $loop->index }}][is_visible]" value="1"
                                       @checked(old("attributes.{$loop->index}.is_visible", $existing->is_visible ?? true)) @disabled(! $canWrite)
                                       class="h-4 w-4 rounded border-ink-300 text-brand-600">
                                Ürün sayfasında göster
                            </label>
                            <label class="flex items-center gap-2 text-xs text-ink-600">
                                <input type="hidden" name="attributes[{{ $loop->index }}][is_variation]" value="0">
                                <input type="checkbox" name="attributes[{{ $loop->index }}][is_variation]" value="1"
                                       @checked(old("attributes.{$loop->index}.is_variation", $existing->is_variation ?? false)) @disabled(! $canWrite)
                                       class="h-4 w-4 rounded border-ink-300 text-brand-600">
                                Varyasyon için kullan
                            </label>
                        </div>
                    </fieldset>
                @endforeach

                @php $customOffset = $attributes->count(); @endphp
                <div data-repeater data-next-index="{{ $customOffset + $customAttributes->count() }}">
                    <p class="mb-2 text-xs font-medium text-ink-700">Ürüne özel özellikler</p>
                    <div data-repeater-list class="space-y-3">
                        @foreach ($customAttributes as $index => $row)
                            @include('admin.products._custom-attribute-row', [
                                'index' => $customOffset + $index,
                                'row' => $row,
                                'canWrite' => $canWrite,
                            ])
                        @endforeach
                    </div>
                    @if ($canWrite)
                        <button type="button" data-repeater-add class="kg-btn-secondary mt-3 px-3 py-1.5 text-xs">Özel özellik ekle</button>
                    @endif
                    <template>
                        @include('admin.products._custom-attribute-row', ['index' => '__INDEX__', 'row' => [], 'canWrite' => true])
                    </template>
                </div>
            </div>

            <div class="kg-card space-y-4 p-6" data-repeater data-next-index="{{ count($faqRows) }}">
                <h2 class="text-sm font-semibold text-ink-900">SSS (FAQPage)</h2>
                <p class="text-xs text-ink-500">Kaynak sitedeki ürün SSS şeması buradan üretilir.</p>
                <div data-repeater-list class="space-y-3">
                    @foreach ($faqRows as $index => $row)
                        @include('admin.products._faq-row', ['index' => $index, 'row' => $row, 'canWrite' => $canWrite])
                    @endforeach
                </div>
                @if ($canWrite)
                    <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">Soru ekle</button>
                @endif
                <template>
                    @include('admin.products._faq-row', ['index' => '__INDEX__', 'row' => [], 'canWrite' => true])
                </template>
            </div>

            <x-admin.seo-fields :model="$product" :previewPath="$editing ? $product->url() : null"/>
        </div>

        <div class="space-y-5">
            <div class="kg-card space-y-4 p-6">
                <div>
                    <label for="status" class="kg-label">Durum</label>
                    <select id="status" name="status" class="kg-field" @disabled(! $canWrite)>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $product->status?->value ?? 'draft') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type" class="kg-label">Tür</label>
                    <select id="type" name="type" class="kg-field" @disabled(! $canWrite)>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type', $product->type?->value ?? 'simple') === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-ink-500">Varyasyonlu ürünü kaydettikten sonra varyasyon ekranı açılır.</p>
                </div>
                <div>
                    <label for="catalog_visibility" class="kg-label">Katalog görünürlüğü</label>
                    <select id="catalog_visibility" name="catalog_visibility" class="kg-field" @disabled(! $canWrite)>
                        @foreach (['visible' => 'Katalog ve arama', 'catalog' => 'Yalnızca katalog', 'search' => 'Yalnızca arama', 'hidden' => 'Gizli'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('catalog_visibility', $product->catalog_visibility ?? 'visible') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="brand_id" class="kg-label">Marka</label>
                    <select id="brand_id" name="brand_id" class="kg-field" @disabled(! $canWrite)>
                        <option value="">—</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id) === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="published_at" class="kg-label">Yayın tarihi</label>
                    <input id="published_at" name="published_at" type="datetime-local"
                           value="{{ old('published_at', $product->published_at?->format('Y-m-d\TH:i')) }}"
                           class="kg-field" @disabled(! $canWrite)>
                </div>
                <div>
                    <label for="position" class="kg-label">Sıra</label>
                    <input id="position" name="position" type="number" min="0"
                           value="{{ old('position', $product->position ?? 0) }}" class="kg-field" @disabled(! $canWrite)>
                </div>
                <div>
                    <label for="barcode" class="kg-label">Barkod</label>
                    <input id="barcode" name="barcode" type="text" maxlength="60"
                           value="{{ old('barcode', $product->barcode) }}" class="kg-field" @disabled(! $canWrite)>
                </div>
            </div>

            <div class="kg-card space-y-3 p-6">
                <p class="text-sm font-semibold text-ink-900">Kategoriler</p>
                <div class="max-h-56 space-y-2 overflow-y-auto rounded-lg border border-ink-200 p-3">
                    @forelse ($categories as $category)
                        <label class="flex items-start gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                                   @checked($selectedCategories->contains($category->id)) @disabled(! $canWrite)
                                   class="mt-0.5 h-4 w-4 rounded border-ink-300 text-brand-600">
                            <span>{{ str_repeat('— ', $category->depth) }}{{ $category->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-ink-500">Önce kategori oluşturun.</p>
                    @endforelse
                </div>
            </div>

            <div class="kg-card space-y-3 p-6">
                <p class="text-sm font-semibold text-ink-900">Etiketler</p>
                <div class="max-h-40 space-y-2 overflow-y-auto rounded-lg border border-ink-200 p-3">
                    @forelse ($tags as $tag)
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                                   @checked($selectedTags->contains($tag->id)) @disabled(! $canWrite)
                                   class="h-4 w-4 rounded border-ink-300 text-brand-600">
                            {{ $tag->name }}
                        </label>
                    @empty
                        <p class="text-xs text-ink-500">Etiket yok.</p>
                    @endforelse
                </div>
            </div>

            <div class="kg-card space-y-4 p-6">
                <x-admin.media-picker name="featured_media_id" label="Öne çıkan görsel"
                                      :selected="old('featured_media_id', $editing ? $product->featuredImage()?->id : null)"/>
                <x-admin.media-picker name="gallery" label="Galeri" :multiple="true"
                                      :selected="old('gallery', $editing ? $product->gallery()->pluck('id')->all() : [])"
                                      :destroy-urls="$editing && $canWrite
                                          ? $product->gallery()->mapWithKeys(
                                              fn ($media) => [$media->id => route('admin.products.gallery.destroy', [$product, $media])]
                                          )->all()
                                          : []"/>
                @if ($editing && $canWrite && $product->gallery()->isNotEmpty())
                    <p class="text-xs text-ink-500">Kayıtlı galeri görsellerindeki ×, formu kaydetmeden üründen çıkarır (kütüphane korunur).</p>
                @endif
            </div>

            <div class="kg-card space-y-3 p-6">
                <p class="text-sm font-semibold text-ink-900">Mağaza rozetleri</p>
                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1"
                           @checked(old('is_featured', $product->is_featured ?? false)) @disabled(! $canWrite)
                           class="h-4 w-4 rounded border-ink-300 text-brand-600">
                    Öne çıkan ürün
                </label>
                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="hidden" name="free_shipping" value="0">
                    <input type="checkbox" name="free_shipping" value="1"
                           @checked(old('free_shipping', $product->free_shipping ?? true)) @disabled(! $canWrite)
                           class="h-4 w-4 rounded border-ink-300 text-brand-600">
                    Ücretsiz kargo
                </label>
                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="hidden" name="show_installments" value="0">
                    <input type="checkbox" name="show_installments" value="1"
                           @checked(old('show_installments', $product->show_installments ?? true)) @disabled(! $canWrite)
                           class="h-4 w-4 rounded border-ink-300 text-brand-600">
                    Taksit göster
                </label>
                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="hidden" name="bulk_quote_enabled" value="0">
                    <input type="checkbox" name="bulk_quote_enabled" value="1"
                           @checked(old('bulk_quote_enabled', $product->bulk_quote_enabled ?? true)) @disabled(! $canWrite)
                           class="h-4 w-4 rounded border-ink-300 text-brand-600">
                    Toplu alım teklifi
                </label>
            </div>

            <div class="kg-card grid grid-cols-2 gap-3 p-6">
                <div>
                    <label for="weight" class="kg-label">Ağırlık (kg)</label>
                    <input id="weight" name="weight" type="number" min="0" step="0.001"
                           value="{{ old('weight', $product->weight) }}" class="kg-field" @disabled(! $canWrite)>
                </div>
                <div>
                    <label for="length" class="kg-label">Uzunluk</label>
                    <input id="length" name="length" type="number" min="0" step="0.01"
                           value="{{ old('length', $product->length) }}" class="kg-field" @disabled(! $canWrite)>
                </div>
                <div>
                    <label for="width" class="kg-label">Genişlik</label>
                    <input id="width" name="width" type="number" min="0" step="0.01"
                           value="{{ old('width', $product->width) }}" class="kg-field" @disabled(! $canWrite)>
                </div>
                <div>
                    <label for="height" class="kg-label">Yükseklik</label>
                    <input id="height" name="height" type="number" min="0" step="0.01"
                           value="{{ old('height', $product->height) }}" class="kg-field" @disabled(! $canWrite)>
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        @if ($canWrite)
            <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        @endif
        <a href="{{ route('admin.products.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>

{{-- Nested form yasagi: silme formlari ana formun disinda; butonlar form= ile baglanir. --}}
@if ($editing && $canWrite)
    @foreach ($product->gallery() as $galleryMedia)
        <form id="media-destroy-{{ $galleryMedia->id }}"
              method="POST"
              action="{{ route('admin.products.gallery.destroy', [$product, $galleryMedia]) }}"
              class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endif
