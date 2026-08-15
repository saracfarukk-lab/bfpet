<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductCategory;
use App\Models\ProductTag;
use App\Models\ProductVariation;
use App\Services\Seo\RedirectWriter;
use Illuminate\Support\Str;

class CatalogImporter
{
    /** @var array<int, int> */
    private array $mediaMap = [];

    /** @var array<int, int> */
    private array $categoryMap = [];

    /** @var array<int, int> */
    private array $tagMap = [];

    /** @var array<int, int> */
    private array $attributeValueMap = [];

    /** @var array<string, int> */
    private array $attributeMap = [];

    public function __construct(
        private readonly ContentRewriter $rewrite,
        private readonly RankMathMapper $rankMath,
        private readonly RedirectWriter $redirects,
    ) {}

    /**
     * @return array<int, int>
     */
    public function mediaMap(): array
    {
        return $this->mediaMap;
    }

    public function import(WordPressDump $dump, ImportReport $report): void
    {
        $this->importMedia($dump, $report);
        $this->importCategories($dump, $report);
        $this->importTags($dump, $report);
        $this->importAttributes($dump, $report);
        $this->importProducts($dump, $report);
        $this->importVariations($dump, $report);
    }

    private function importMedia(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->postsOf('attachment', ['inherit', 'publish']) as $post) {
            $id = (int) $post['ID'];
            $file = $dump->meta($id, '_wp_attached_file');
            $path = $this->rewrite->uploadsPath($file ?: ($post['guid'] ?? null));

            if ($path === null) {
                $report->bump('media', 'skipped');

                continue;
            }

            $meta = WordPressDump::maybeUnserialize($dump->meta($id, '_wp_attachment_metadata') ?? '');
            $sizes = is_array($meta) ? ($meta['sizes'] ?? null) : null;

            $existing = Media::query()->where('legacy_wp_id', $id)->first()
                ?? Media::query()->where('legacy_path', $path)->first();
            $payload = [
                'disk' => 'media',
                'path' => $path,
                'legacy_path' => $path,
                'filename' => basename($path),
                'mime_type' => $post['post_mime_type'] ?: null,
                'width' => is_array($meta) ? ($meta['width'] ?? null) : null,
                'height' => is_array($meta) ? ($meta['height'] ?? null) : null,
                'alt' => $dump->meta($id, '_wp_attachment_image_alt'),
                'title' => $post['post_title'] ?: basename($path),
                'caption' => $post['post_excerpt'] ?: null,
                'sizes' => is_array($sizes) ? $sizes : null,
            ];

            if ($existing === null) {
                $payload['legacy_wp_id'] = $id;
                $existing = Media::query()->create($payload);
                $report->bump('media');
            } else {
                if ($existing->legacy_wp_id === null) {
                    $payload['legacy_wp_id'] = $id;
                }

                $existing->update($payload);
                $report->bump('media', 'updated');
            }

            $this->mediaMap[$id] = $existing->id;
        }
    }

    private function importCategories(WordPressDump $dump, ImportReport $report): void
    {
        $headings = (array) config('kosar.import.category_headings', []);
        $pending = $dump->termsOf('product_cat');
        $guard = 0;

        while ($pending !== [] && $guard++ < 20) {
            $next = [];

            foreach ($pending as $term) {
                $parentId = null;

                if ((int) $term['parent'] > 0) {
                    $parentId = $this->categoryMap[(int) $term['parent']] ?? null;

                    if ($parentId === null) {
                        $next[] = $term;

                        continue;
                    }
                }

                $payload = [
                    'parent_id' => $parentId,
                    'name' => $term['name'],
                    'description' => $this->rewrite->html($term['description'] ?: null),
                    'long_description' => $this->rewrite->html($dump->termMeta((int) $term['term_id'], 'kg_long_description')),
                    'heading' => $headings[$term['slug']] ?? null,
                    'image_media_id' => $this->mediaMap[(int) ($dump->termMeta((int) $term['term_id'], 'thumbnail_id') ?: 0)] ?? null,
                    'position' => 0,
                    'is_visible' => true,
                ];

                $category = ProductCategory::query()->where('slug', $term['slug'])->first()
                    ?? ProductCategory::query()->where('legacy_term_id', $term['term_id'])->first();

                if ($category === null) {
                    $payload['slug'] = $term['slug'];
                    $payload['legacy_term_id'] = $term['term_id'];
                    $category = ProductCategory::query()->create($payload);
                    $report->bump('product_categories');
                } else {
                    if ($category->legacy_term_id === null) {
                        $payload['legacy_term_id'] = $term['term_id'];
                    }

                    if ($category->slug === $term['slug'] || ! ProductCategory::query()->where('slug', $term['slug'])->where('id', '!=', $category->id)->exists()) {
                        $payload['slug'] = $term['slug'];
                    }

                    $category->update($payload);
                    $report->bump('product_categories', 'updated');
                }

                $this->rankMath->apply($category, $dump->termMeta[(int) $term['term_id']] ?? []);
                $this->categoryMap[(int) $term['term_id']] = $category->id;
            }

            $pending = $next;
        }
    }

    private function importTags(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->termsOf('product_tag') as $term) {
            $tag = ProductTag::query()->where('slug', $term['slug'])->first()
                ?? ProductTag::query()->where('legacy_term_id', $term['term_id'])->first();

            $payload = [
                'name' => $term['name'],
                'slug' => $term['slug'],
                'description' => $this->rewrite->html($term['description'] ?: null),
            ];

            if ($tag === null) {
                $payload['legacy_term_id'] = $term['term_id'];
                $tag = ProductTag::query()->create($payload);
                $report->bump('product_tags');
            } else {
                if ($tag->legacy_term_id === null) {
                    $payload['legacy_term_id'] = $term['term_id'];
                }

                $tag->update($payload);
                $report->bump('product_tags', 'updated');
            }
            $this->tagMap[(int) $term['term_id']] = $tag->id;
        }
    }

    private function importAttributes(WordPressDump $dump, ImportReport $report): void
    {
        $labels = [];

        foreach ($dump->attributeTaxonomies as $row) {
            $name = (string) ($row['attribute_name'] ?? '');
            $labels['pa_'.$name] = (string) ($row['attribute_label'] ?? $name);
        }

        foreach ($dump->termTaxonomies as $tt) {
            $taxonomy = (string) ($tt['taxonomy'] ?? '');

            if (! str_starts_with($taxonomy, 'pa_')) {
                continue;
            }

            $attribute = Attribute::query()->updateOrCreate(
                ['legacy_taxonomy' => $taxonomy],
                [
                    'name' => $labels[$taxonomy] ?? Str::title(str_replace(['pa_', '-'], ['', ' '], $taxonomy)),
                    'slug' => Str::after($taxonomy, 'pa_'),
                    'type' => 'select',
                    'position' => 0,
                ],
            );
            $this->attributeMap[$taxonomy] = $attribute->id;
            $report->bump('attributes', $attribute->wasRecentlyCreated ? 'created' : 'updated');
        }

        foreach ($this->attributeMap as $taxonomy => $attributeId) {
            foreach ($dump->termsOf($taxonomy) as $term) {
                $value = AttributeValue::query()->updateOrCreate(
                    ['legacy_term_id' => $term['term_id']],
                    [
                        'attribute_id' => $attributeId,
                        'value' => $term['name'],
                        'slug' => $term['slug'],
                    ],
                );
                $this->attributeValueMap[(int) $term['term_id']] = $value->id;
                $report->bump('attribute_values', $value->wasRecentlyCreated ? 'created' : 'updated');
            }
        }
    }

    private function importProducts(WordPressDump $dump, ImportReport $report): void
    {
        $brandId = $this->defaultBrand();

        foreach ($dump->postsOf('product', ['publish', 'draft', 'private']) as $post) {
            $id = (int) $post['ID'];
            $types = $dump->objectTerms($id, 'product_type');
            $typeSlug = $types[0]['slug'] ?? 'simple';
            $visibility = collect($dump->objectTerms($id, 'product_visibility'))->pluck('slug');

            $manage = $dump->meta($id, '_manage_stock') === 'yes';
            $stock = $dump->meta($id, '_stock');
            $oldSlug = $dump->meta($id, '_wp_old_slug');

            $payload = [
                'type' => $typeSlug === 'variable' ? ProductType::Variable : ProductType::Simple,
                'status' => ProductStatus::fromLegacy((string) $post['post_status']),
                'name' => html_entity_decode((string) $post['post_title'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'slug' => WordPressDump::slug((string) $post['post_name'], (string) $post['post_title'], $id),
                'sku' => $dump->meta($id, '_sku') ?: null,
                'barcode' => $this->firstMeta($dump, $id, [
                    '_hepsiburada_barcode',
                    '_barcode',
                    '_alg_ean',
                ]),
                'short_description' => $this->rewrite->html($post['post_excerpt'] ?: null),
                'description' => $this->rewrite->html($post['post_content'] ?: null),
                'brand_id' => $brandId,
                'regular_price' => $this->money($dump->meta($id, '_regular_price')),
                'sale_price' => $this->money($dump->meta($id, '_sale_price')),
                'tax_rate' => 20,
                'manage_stock' => $manage,
                'stock_quantity' => $manage ? (int) $stock : 0,
                'stock_status' => StockStatus::tryFrom((string) ($dump->meta($id, '_stock_status') ?: 'instock')) ?? StockStatus::InStock,
                'allow_backorders' => $dump->meta($id, '_backorders') === 'yes',
                'weight' => $this->money($dump->meta($id, '_weight')),
                'is_featured' => $visibility->contains('featured'),
                'catalog_visibility' => $visibility->contains('exclude-from-catalog') ? 'hidden' : 'visible',
                'position' => (int) ($post['menu_order'] ?? 0),
                'free_shipping' => true,
                'show_installments' => true,
                'bulk_quote_enabled' => true,
                'legacy_wp_id' => $id,
                'published_at' => WordPressDump::datetime($post['post_date_gmt'] ?? null),
            ];

            $product = Product::query()->updateOrCreate(['legacy_wp_id' => $id], $payload);
            $report->bump('products', $product->wasRecentlyCreated ? 'created' : 'updated');

            $categoryIds = collect($dump->objectTerms($id, 'product_cat'))
                ->map(fn (array $term): ?int => $this->categoryMap[(int) $term['term_id']] ?? null)
                ->filter()
                ->values()
                ->all();
            $product->categories()->sync($categoryIds);

            $tagIds = collect($dump->objectTerms($id, 'product_tag'))
                ->map(fn (array $term): ?int => $this->tagMap[(int) $term['term_id']] ?? null)
                ->filter()
                ->values()
                ->all();
            $product->tags()->sync($tagIds);

            $this->syncProductAttributes($product, $dump, $id);
            $this->syncProductMedia($product, $dump, $id);
            $this->rankMath->apply($product, $dump->allMeta($id));

            if (filled($oldSlug) && $oldSlug !== $product->slug) {
                $this->redirects->move(
                    '/'.config('kosar.urls.product_base').'/'.$oldSlug.'/',
                    $product->url(),
                    'wp-old-slug',
                );
            }
        }
    }

    private function importVariations(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->postsOf('product_variation', ['publish', 'private']) as $post) {
            $id = (int) $post['ID'];
            $parent = Product::query()->where('legacy_wp_id', (int) ($post['post_parent'] ?? 0))->first();

            if ($parent === null) {
                $report->bump('variations', 'skipped');

                continue;
            }

            $manage = $dump->meta($id, '_manage_stock') === 'yes';
            $thumb = (int) ($dump->meta($id, '_thumbnail_id') ?: 0);

            $payload = [
                'product_id' => $parent->id,
                'sku' => $dump->meta($id, '_sku') ?: null,
                'barcode' => $this->firstMeta($dump, $id, [
                    '_hepsiburada_barcode',
                    '_barcode',
                    '_alg_ean',
                ]),
                'attribute_values' => $this->variationAttributes($dump, $id),
                'regular_price' => $this->money($dump->meta($id, '_regular_price')),
                'sale_price' => $this->money($dump->meta($id, '_sale_price')),
                'manage_stock' => $manage,
                'stock_quantity' => $manage ? (int) $dump->meta($id, '_stock') : 0,
                'stock_status' => StockStatus::tryFrom((string) ($dump->meta($id, '_stock_status') ?: 'instock')) ?? StockStatus::InStock,
                'weight' => $this->money($dump->meta($id, '_weight')),
                'image_media_id' => $this->mediaMap[$thumb] ?? null,
                'is_active' => ($post['post_status'] ?? '') === 'publish',
                'position' => (int) ($post['menu_order'] ?? 0),
                'legacy_wp_id' => $id,
            ];

            $variation = ProductVariation::query()->updateOrCreate(['legacy_wp_id' => $id], $payload);
            $report->bump('variations', $variation->wasRecentlyCreated ? 'created' : 'updated');
        }
    }

    /**
     * @return array<string, string>
     */
    private function variationAttributes(WordPressDump $dump, int $wpId): array
    {
        $values = [];

        foreach ($dump->allMeta($wpId) as $key => $value) {
            if (! str_starts_with($key, 'attribute_') || $value === '') {
                continue;
            }

            $taxonomy = substr($key, strlen('attribute_'));
            $label = $value;

            if (str_starts_with($taxonomy, 'pa_')) {
                $resolved = AttributeValue::query()
                    ->where('slug', $value)
                    ->whereHas('attribute', fn ($query) => $query->where('legacy_taxonomy', $taxonomy))
                    ->value('value');
                $label = $resolved ?: $value;
            }

            $values[$taxonomy] = $label;
        }

        return $values;
    }

    private function syncProductAttributes(Product $product, WordPressDump $dump, int $wpId): void
    {
        $product->productAttributes()->delete();
        $position = 0;
        $raw = WordPressDump::maybeUnserialize($dump->meta($wpId, '_product_attributes') ?? '');
        $raw = is_array($raw) ? $raw : [];

        foreach ($this->attributeMap as $taxonomy => $attributeId) {
            $terms = $dump->objectTerms($wpId, $taxonomy);

            if ($terms === []) {
                continue;
            }

            $meta = $raw[$taxonomy] ?? [];
            $row = ProductAttribute::query()->create([
                'product_id' => $product->id,
                'attribute_id' => $attributeId,
                'is_visible' => (int) ($meta['is_visible'] ?? 1) === 1,
                'is_variation' => (int) ($meta['is_variation'] ?? 0) === 1,
                'position' => (int) ($meta['position'] ?? $position++),
            ]);

            $valueIds = collect($terms)
                ->map(fn (array $term): ?int => $this->attributeValueMap[(int) $term['term_id']] ?? null)
                ->filter()
                ->all();

            $row->values()->sync($valueIds);
        }

        foreach ($raw as $key => $meta) {
            if (! is_array($meta) || (int) ($meta['is_taxonomy'] ?? 0) === 1) {
                continue;
            }

            ProductAttribute::query()->create([
                'product_id' => $product->id,
                'custom_name' => (string) ($meta['name'] ?? $key),
                'custom_values' => array_values(array_filter(array_map('trim', explode('|', (string) ($meta['value'] ?? ''))))),
                'is_visible' => (int) ($meta['is_visible'] ?? 1) === 1,
                'is_variation' => (int) ($meta['is_variation'] ?? 0) === 1,
                'position' => (int) ($meta['position'] ?? $position++),
            ]);
        }
    }

    private function syncProductMedia(Product $product, WordPressDump $dump, int $wpId): void
    {
        $product->media()->detach();

        $thumb = (int) ($dump->meta($wpId, '_thumbnail_id') ?: 0);

        if ($thumb && isset($this->mediaMap[$thumb])) {
            $featured = Media::query()->find($this->mediaMap[$thumb]);

            if ($featured !== null) {
                $product->attachMedia($featured, Product::MEDIA_FEATURED, 0);
            }
        }

        $gallery = array_filter(array_map('intval', explode(',', (string) ($dump->meta($wpId, '_product_image_gallery') ?: ''))));

        foreach (array_values($gallery) as $index => $mediaWpId) {
            if (! isset($this->mediaMap[$mediaWpId])) {
                continue;
            }

            $image = Media::query()->find($this->mediaMap[$mediaWpId]);

            if ($image !== null) {
                $product->attachMedia($image, Product::MEDIA_GALLERY, $index);
            }
        }
    }

    private function defaultBrand(): ?int
    {
        $name = (string) config('kosar.import.default_brand', 'Koşar');

        if ($name === '') {
            return null;
        }

        $brand = Brand::query()->firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'position' => 0],
        );

        return $brand->id;
    }

    /**
     * @param  list<string>  $keys
     */
    private function firstMeta(WordPressDump $dump, int $id, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = trim((string) ($dump->meta($id, $key) ?: ''));

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function money(?string $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}
