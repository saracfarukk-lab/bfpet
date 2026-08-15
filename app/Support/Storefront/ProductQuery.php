<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ProductQuery
{
    /**
     * @return Builder<Product>
     */
    public static function visible(): Builder
    {
        return Product::query()
            ->with(['media', 'brand', 'variations', 'categories'])
            ->visibleInCatalog();
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function sorted(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'price-asc' => $query->orderByRaw('COALESCE(sale_price, regular_price) asc'),
            'price-desc' => $query->orderByRaw('COALESCE(sale_price, regular_price) desc'),
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderBy('position')->orderByDesc('id'),
        };
    }

    /**
     * @param  Builder<Product>  $query
     * @return LengthAwarePaginator<int, Product>
     */
    public static function paginate(Builder $query, string $sort = 'featured', ?int $perPage = null): LengthAwarePaginator
    {
        $perPage ??= (int) config('kosar.storefront.products_per_page');

        return self::sorted($query, $sort)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  Builder<Product>  $query
     * @return LengthAwarePaginator<int, Product>
     */
    public static function paginateFiltered(Builder $query, CatalogFilter $filter): LengthAwarePaginator
    {
        return self::paginate($filter->apply($query), $filter->sort, $filter->perPage);
    }

    /**
     * @param  iterable<int, Product>  $products
     * @return Collection<int, Product>
     */
    public static function relatedTo(iterable $products, int $limit = 4): Collection
    {
        $source = collect($products)->filter();
        $exclude = $source->pluck('id')->filter()->all();
        $categoryIds = $source
            ->flatMap(fn (Product $product) => $product->relationLoaded('categories')
                ? $product->categories->pluck('id')
                : [])
            ->unique()
            ->filter()
            ->all();

        $query = self::visible()->when($exclude !== [], fn (Builder $q) => $q->whereKeyNot($exclude));

        if ($categoryIds !== []) {
            $query->whereHas(
                'categories',
                fn (Builder $q) => $q->whereIn('product_categories.id', $categoryIds),
            );
        }

        return $query
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
