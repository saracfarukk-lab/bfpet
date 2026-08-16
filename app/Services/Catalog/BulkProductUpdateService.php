<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Enums\StockStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class BulkProductUpdateService
{
    public function __construct(private readonly ProductChangeRecorder $changes) {}
    /**
     * @param  array<string, mixed>  $filters
     */
    public function countMatching(array $filters): int
    {
        return $this->filterQuery($filters)->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $actions
     * @return array{matched: int, updated: int, skipped: int}
     */
    public function apply(array $filters, array $actions): array
    {
        if (! $this->hasAnyAction($actions)) {
            throw new InvalidArgumentException('En az bir güncelleme alanı seçmelisiniz.');
        }

        $matched = 0;
        $updated = 0;
        $skipped = 0;

        $this->filterQuery($filters)
            ->orderBy('id')
            ->chunkById(100, function (Collection $products) use ($actions, &$matched, &$updated, &$skipped): void {
                foreach ($products as $product) {
                    $matched++;
                    if ($this->applyToProduct($product, $actions)) {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                }
            });

        return compact('matched', 'updated', 'skipped');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    private function filterQuery(array $filters): Builder
    {
        return Product::query()
            ->when(! empty($filters['q']), function (Builder $query) use ($filters): void {
                $term = (string) $filters['q'];
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                });
            })
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['brand_id']), fn (Builder $q) => $q->where('brand_id', (int) $filters['brand_id']))
            ->when(! empty($filters['category_id']), fn (Builder $q) => $q->whereHas(
                'categories',
                fn (Builder $c) => $c->whereKey((int) $filters['category_id']),
            ))
            ->when(! empty($filters['ids']) && is_array($filters['ids']), fn (Builder $q) => $q->whereIn('id', $filters['ids']));
    }

    /**
     * @param  array<string, mixed>  $actions
     */
    private function hasAnyAction(array $actions): bool
    {
        foreach (['status', 'brand_id', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status', 'category_id'] as $key) {
            if (array_key_exists($key, $actions) && $actions[$key] !== null && $actions[$key] !== '') {
                return true;
            }
        }

        return ! empty($actions['clear_sale']);
    }

    /**
     * @param  array<string, mixed>  $actions
     */
    private function applyToProduct(Product $product, array $actions): bool
    {
        $before = $this->changes->snapshot($product);
        $dirty = false;

        if (isset($actions['status']) && $actions['status'] !== '') {
            $product->status = ProductStatus::from((string) $actions['status']);
            $dirty = true;
        }

        if (array_key_exists('brand_id', $actions) && $actions['brand_id'] !== '' && $actions['brand_id'] !== null) {
            $product->brand_id = (int) $actions['brand_id'] ?: null;
            $dirty = true;
        }

        if (isset($actions['regular_price']) && $actions['regular_price'] !== '') {
            $product->regular_price = (float) $actions['regular_price'];
            $dirty = true;
        }

        if (! empty($actions['clear_sale'])) {
            $product->sale_price = null;
            $product->sale_starts_at = null;
            $product->sale_ends_at = null;
            $dirty = true;
        } elseif (isset($actions['sale_price']) && $actions['sale_price'] !== '') {
            $product->sale_price = (float) $actions['sale_price'];
            $dirty = true;
        }

        if (isset($actions['stock_quantity']) && $actions['stock_quantity'] !== '') {
            $product->manage_stock = true;
            $product->stock_quantity = (int) $actions['stock_quantity'];
            $dirty = true;
        }

        if (isset($actions['stock_status']) && $actions['stock_status'] !== '') {
            $product->stock_status = StockStatus::from((string) $actions['stock_status']);
            $dirty = true;
        }

        if ($dirty) {
            $product->save();
        }

        if (! empty($actions['category_id'])) {
            $product->categories()->syncWithoutDetaching([(int) $actions['category_id']]);
            $dirty = true;
        }

        if ($dirty) {
            $this->changes->record($product, $before, 'bulk');
        }

        return $dirty;
    }
}
