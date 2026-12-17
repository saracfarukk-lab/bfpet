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
