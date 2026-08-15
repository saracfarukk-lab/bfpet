<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Collection;

final class HomeCatalog
{
    /**
     * @return Collection<int, ProductCategory>
     */
    public function categories(): Collection
    {
        $all = ProductCategory::query()
            ->where('is_visible', true)
            ->with('image')
            ->orderBy('depth')
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $children = $all->where('depth', '>', 0)->values();

        return $children->isNotEmpty() ? $children : $all;
    }

    /**
     * @return Collection<int, array{category: ProductCategory, title: string, text: string, image: string}>
     */
    public function spots(): Collection
    {
        $rows = collect();

        foreach ((array) config('kosar.storefront.home.spots', []) as $spot) {
            $slug = (string) ($spot['slug'] ?? '');
            $category = ProductCategory::query()
                ->where('is_visible', true)
                ->where('slug', $slug)
                ->with('image')
                ->first();

            if ($category === null) {
                continue;
            }

            $rows->push([
                'category' => $category,
                'title' => (string) ($spot['title'] ?: $category->name),
                'text' => (string) ($spot['text'] ?? ''),
                'image' => (string) ($spot['image'] ?? $category->image?->url() ?? ''),
            ]);
        }

        return $rows;
    }

    /**
     * @return Collection<int, \App\Models\Product>
     */
    public function productsIn(string $slug, int $limit = 8): Collection
    {
        $category = ProductCategory::query()
            ->where('is_visible', true)
            ->where('slug', $slug)
            ->first();

        if ($category === null) {
            return collect();
        }

        $ids = ProductCategory::query()
            ->where('path', $category->path)
            ->orWhere('path', 'like', $category->path.'/%')
            ->pluck('id');

        return ProductQuery::visible()
            ->whereHas('categories', fn ($query) => $query->whereIn('product_categories.id', $ids))
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function productsInOrFeatured(string $slug, int $limit = 8): Collection
    {
        $products = $this->productsIn($slug, $limit);

        return $products->isNotEmpty() ? $products : $this->featured($limit);
    }

    /**
     * @param  list<int>  $legacyIds
     * @return Collection<int, Product>
     */
    public function productsByLegacyIds(array $legacyIds, int $limit = 8): Collection
    {
        $ids = array_values(array_filter(array_map('intval', $legacyIds)));

        if ($ids === []) {
            return collect();
        }

        return ProductQuery::visible()
            ->whereIn('legacy_wp_id', $ids)
            ->get()
            ->sortBy(fn (Product $product) => array_search((int) $product->legacy_wp_id, $ids, true))
            ->values()
            ->take($limit);
    }

    /**
     * @return Collection<int, \App\Models\Product>
     */
    public function featured(int $limit = 8): Collection
    {
        return ProductQuery::visible()
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, \App\Models\Product>
     */
    public function onSale(int $limit = 8): Collection
    {
        return ProductQuery::visible()
            ->onSale()
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Post>
     */
    public function posts(int $limit = 3): Collection
    {
        return Post::query()
            ->published()
            ->with('featuredMedia')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
