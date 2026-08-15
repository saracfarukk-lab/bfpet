<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductAttribute;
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

            $product->update($this->attributes($data, $product));

            $this->syncRelations($product, $data);
            $this->recordStockMovement($product, $previousStock, $data, $userId);

            if ($previousSlug !== $product->slug) {
                $this->redirects->move(
                    '/'.config('kosar.urls.product_base').'/'.$previousSlug.'/',
                    $product->url(),
                );
            }

            return $product;
        });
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

            'regular_price' => $data['regular_price'] ?? null,
            'sale_price' => $data['sale_price'] ?? null,
            'sale_starts_at' => $data['sale_starts_at'] ?? null,
            'sale_ends_at' => $data['sale_ends_at'] ?? null,
            'cost_price' => $data['cost_price'] ?? null,
            'tax_rate' => $data['tax_rate'],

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
