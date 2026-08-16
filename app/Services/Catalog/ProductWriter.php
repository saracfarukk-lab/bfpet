<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariation;
use App\Models\StockMovement;
use App\Services\Seo\RedirectWriter;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Content\SlugGenerator;
use Illuminate\Support\Facades\DB;

/**
 * Urun kaydetme mantigi.
 *
 * Controller yalnizca dogrulanmis veriyi iletir; kategori/etiket/medya/ozellik
 * senkronu, stok hareketi ve SEO kaydi burada tek islemde yapilir.
 */
class ProductWriter
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly SeoMetaWriter $seo,
        private readonly RedirectWriter $redirects,
        private readonly ProductChangeRecorder $changes,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $userId = null): Product
    {
        return DB::transaction(function () use ($data, $userId): Product {
            $product = Product::query()->create($this->attributes($data));

            $this->syncRelations($product, $data);
            $this->recordStockMovement($product, 0, $data, $userId);

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data, ?int $userId = null): Product
    {
        return DB::transaction(function () use ($product, $data, $userId): Product {
            $previousSlug = $product->slug;
            $previousStock = (int) $product->stock_quantity;
            $before = $this->changes->snapshot($product);

            $product->update($this->attributes($data, $product));

            $this->syncRelations($product, $data);
            $this->recordStockMovement($product, $previousStock, $data, $userId);

            if ($previousSlug !== $product->slug) {
                $this->redirects->move(
                    '/'.config('kosar.urls.product_base').'/'.$previousSlug.'/',
                    $product->url(),
                );
            }

            $this->changes->record($product, $before, 'form');

            return $product;
        });
    }

    /**
     * Ürünü taslak kopya olarak çoğaltır (kategori, etiket, medya, özellik, SEO, varyasyon).
     * Stok sıfırlanır; SKU/slug benzersiz üretilir.
     */
    public function duplicate(Product $product, ?int $userId = null): Product
    {
        return DB::transaction(function () use ($product): Product {
            $product->loadMissing([
                'categories', 'tags', 'media', 'productAttributes.values', 'variations', 'seoMeta',
            ]);

            $copy = $product->replicate([
                'slug', 'sku', 'barcode', 'legacy_wp_id', 'average_rating', 'review_count',
                'published_at',
            ]);

            $copy->name = $product->name.' (Kopya)';
            $copy->slug = $this->slugs->unique($product->slug.'-kopya', Product::class);
            $copy->sku = $this->uniqueSku($product->sku);
            $copy->barcode = null;
            $copy->status = ProductStatus::Draft;
            $copy->stock_quantity = 0;
            $copy->average_rating = 0;
            $copy->review_count = 0;
            $copy->legacy_wp_id = null;
            $copy->published_at = null;
            $copy->save();

            $copy->categories()->sync($product->categories->modelKeys());
            $copy->tags()->sync($product->tags->modelKeys());

            $mediaPivot = [];
            foreach ($product->media as $media) {
                $mediaPivot[$media->id] = [
                    'role' => $media->pivot->role,
                    'position' => $media->pivot->position,
                ];
            }
            if ($mediaPivot !== []) {
                $copy->media()->sync($mediaPivot);
            }

            foreach ($product->productAttributes as $attribute) {
                $newAttr = $copy->productAttributes()->create([
                    'attribute_id' => $attribute->attribute_id,
                    'custom_name' => $attribute->custom_name,
                    'custom_values' => $attribute->custom_values,
                    'is_visible' => $attribute->is_visible,
                    'is_variation' => $attribute->is_variation,
                    'position' => $attribute->position,
                ]);
                $newAttr->values()->sync($attribute->values->modelKeys());
            }

            foreach ($product->variations as $variation) {
                $copy->variations()->create([
                    'sku' => $this->uniqueVariationSku($variation->sku),
                    'barcode' => null,
                    'attribute_values' => $variation->attribute_values,
                    'regular_price' => $variation->regular_price,
                    'sale_price' => $variation->sale_price,
                    'manage_stock' => $variation->manage_stock,
                    'stock_quantity' => 0,
                    'stock_status' => $variation->stock_status,
                    'weight' => $variation->weight,
                    'image_media_id' => $variation->image_media_id,
                    'is_active' => $variation->is_active,
                    'position' => $variation->position,
                ]);
            }

            if ($product->seoMeta !== null) {
                $seo = $product->seoMeta->only([
                    'title', 'description', 'canonical', 'is_indexable', 'is_followable',
                    'og_title', 'og_description', 'og_image_media_id', 'breadcrumb_title', 'focus_keyword',
                ]);
                $seo['canonical'] = null;
                $this->seo->save($copy, $seo);
            }

            return $copy->fresh() ?? $copy;
        });
    }

    private function uniqueSku(?string $sku): ?string
    {
        if ($sku === null || $sku === '') {
            return null;
        }

        $base = mb_substr($sku.'-K', 0, 110);
        $candidate = $base;
        $i = 2;

        while (Product::query()->where('sku', $candidate)->exists()) {
            $candidate = mb_substr($base.'-'.$i, 0, 120);
            $i++;
        }

        return $candidate;
    }

    private function uniqueVariationSku(?string $sku): ?string
    {
        if ($sku === null || $sku === '') {
            return null;
        }

        $base = mb_substr($sku.'-K', 0, 110);
        $candidate = $base;
        $i = 2;

        while (ProductVariation::query()->where('sku', $candidate)->exists()) {
            $candidate = mb_substr($base.'-'.$i, 0, 120);
            $i++;
        }

        return $candidate;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Product $product = null): array
    {
        return [
            'name' => $data['name'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['name'], Product::class, $product?->id),
            'type' => $data['type'],
            'status' => $data['status'],
            'sku' => $data['sku'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,
            'published_at' => $data['published_at'] ?? $product?->published_at ?? now(),

            'regular_price' => array_key_exists('regular_price', $data) ? ($data['regular_price'] ?? null) : $product?->regular_price,
            'sale_price' => array_key_exists('sale_price', $data) ? ($data['sale_price'] ?? null) : $product?->sale_price,
            'sale_starts_at' => array_key_exists('sale_starts_at', $data) ? ($data['sale_starts_at'] ?? null) : $product?->sale_starts_at,
            'sale_ends_at' => array_key_exists('sale_ends_at', $data) ? ($data['sale_ends_at'] ?? null) : $product?->sale_ends_at,
            'cost_price' => array_key_exists('cost_price', $data) ? ($data['cost_price'] ?? null) : $product?->cost_price,
            'tax_rate' => $data['tax_rate'] ?? $product?->tax_rate ?? 20,

            'manage_stock' => (bool) ($data['manage_stock'] ?? false),
            'stock_quantity' => $data['stock_quantity'] ?? 0,
            'stock_status' => $data['stock_status'],
            'low_stock_threshold' => $data['low_stock_threshold'] ?? null,
            'allow_backorders' => (bool) ($data['allow_backorders'] ?? false),

            'weight' => $data['weight'] ?? null,
            'length' => $data['length'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,

            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'catalog_visibility' => $data['catalog_visibility'],
            'position' => $data['position'] ?? 0,
            'free_shipping' => (bool) ($data['free_shipping'] ?? false),
            'show_installments' => (bool) ($data['show_installments'] ?? false),
            'bulk_quote_enabled' => (bool) ($data['bulk_quote_enabled'] ?? false),

            'faq' => $this->faq($data['faq'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRelations(Product $product, array $data): void
    {
        $product->categories()->sync($data['categories'] ?? []);
        $product->tags()->sync($data['tags'] ?? []);

        $this->syncMedia($product, $data);
        $this->syncAttributes($product, $data['attributes'] ?? []);
        $this->seo->save($product, $data['seo'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncMedia(Product $product, array $data): void
    {
        $pivot = [];

        if (filled($data['featured_media_id'] ?? null)) {
            $pivot[(int) $data['featured_media_id']] = ['role' => Product::MEDIA_FEATURED, 'position' => 0];
        }

        foreach (array_values($data['gallery'] ?? []) as $position => $mediaId) {
            // One cikan gorsel galeride tekrar edilmez.
            if ((int) $mediaId === (int) ($data['featured_media_id'] ?? 0)) {
                continue;
            }

            $pivot[(int) $mediaId] = ['role' => Product::MEDIA_GALLERY, 'position' => $position];
        }

        $product->media()->sync($pivot);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncAttributes(Product $product, array $rows): void
    {
        $keptIds = [];

        foreach (array_values($rows) as $position => $row) {
            $attributeId = filled($row['attribute_id'] ?? null) ? (int) $row['attribute_id'] : null;
            $customName = trim((string) ($row['custom_name'] ?? ''));
            $customValues = $this->lines((string) ($row['custom_values'] ?? ''));

            if ($attributeId !== null && ($row['values'] ?? []) === []) {
                continue;
            }

            if ($attributeId === null && ($customName === '' || $customValues === [])) {
                continue;
            }

            /** @var ProductAttribute $attribute */
            $attribute = $product->productAttributes()->updateOrCreate(
                $attributeId !== null
                    ? ['attribute_id' => $attributeId]
                    : ['custom_name' => $customName],
                [
                    'custom_name' => $attributeId !== null ? null : $customName,
                    'custom_values' => $attributeId !== null ? null : $customValues,
                    'is_visible' => (bool) ($row['is_visible'] ?? true),
                    'is_variation' => (bool) ($row['is_variation'] ?? false),
                    'position' => $position,
                ],
            );

            $attribute->values()->sync($attributeId !== null ? ($row['values'] ?? []) : []);
            $keptIds[] = $attribute->id;
        }

        $product->productAttributes()->whereKeyNot($keptIds)->delete();
    }

    /**
     * Stok elle degistirildiginde iz birakilir; boylece paneldeki her
     * duzeltme sonradan takip edilebilir.
     *
     * @param  array<string, mixed>  $data
     */
    private function recordStockMovement(Product $product, int $previousStock, array $data, ?int $userId): void
    {
        $current = (int) $product->stock_quantity;

        if ($current === $previousStock) {
            return;
        }

        StockMovement::query()->create([
            'product_id' => $product->id,
            'reason' => StockMovement::REASON_MANUAL,
            'quantity_change' => $current - $previousStock,
            'quantity_after' => $current,
            'user_id' => $userId,
            'note' => $data['stock_note'] ?? null,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array{question: string, answer: string}>|null
     */
    private function faq(array $rows): ?array
    {
        $faq = [];

        foreach ($rows as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));

            if ($question !== '' && $answer !== '') {
                $faq[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $faq === [] ? null : $faq;
    }

    /**
     * @return list<string>
     */
    private function lines(string $raw): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $raw) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
