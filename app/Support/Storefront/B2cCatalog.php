<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ana sayfa ürün şeritleri: marka (LUPOX/MYNX), yeni gelenler,
 * çok satanlar, kampanyalar ve öne çıkan kategoriler.
 * Ayarlar config/bfpet.php içindeki "b2c" anahtarından okunur.
 */
final class B2cCatalog
{
    public function __construct(private readonly HomeCatalog $home) {}

    /**
     * Belirtilen markanın görünür ürünleri. Marka bulunamazsa boş döner,
     * şerit görünümde gizlenir.
     *
     * @return Collection<int, Product>
     */
    public function brandRail(string $key, int $limit = 8): Collection
    {
        $brandSlug = (string) config("bfpet.b2c.brands.{$key}.brand_slug", $key);

        return ProductQuery::visible()
            ->whereHas('brand', fn ($query) => $query->where('slug', $brandSlug))
            ->orderByDesc('is_featured')
            ->orderBy('position')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function brandUrl(string $key): ?string
    {
        $url = config("bfpet.b2c.brands.{$key}.url");

        if (is_string($url) && $url !== '') {
            return $url;
        }

        $categorySlug = (string) config("bfpet.b2c.brands.{$key}.category_slug", $key);
        $category = ProductCategory::query()
            ->where('is_visible', true)
            ->where('slug', $categorySlug)
            ->first();

        return $category?->url();
    }

    /**
     * @return Collection<int, Product>
     */
    public function arrivals(int $limit = 8): Collection
    {
        return ProductQuery::visible()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Satış adedine göre (iptal/iade/başarısız siparişler hariç).
     * Henüz satış yoksa öne çıkan ürünlere düşer.
     *
     * @return Collection<int, Product>
     */
    public function bestsellers(int $limit = 8): Collection
    {
        $excluded = [
            OrderStatus::Cancelled->value,
            OrderStatus::Refunded->value,
            OrderStatus::Failed->value,
        ];

        $ranked = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotNull('order_items.product_id')
            ->whereNotIn('orders.status', $excluded)
            ->groupBy('order_items.product_id')
            ->orderByRaw('SUM(order_items.quantity) DESC')
            ->limit($limit * 3)
            ->pluck('order_items.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($ranked === []) {
            return $this->home->featured($limit);
        }

        return ProductQuery::visible()
            ->whereIn('id', $ranked)
            ->get()
            ->sortBy(fn (Product $product) => array_search((int) $product->getKey(), $ranked, true))
            ->values()
            ->take($limit);
    }

    /**
     * @return Collection<int, Product>
     */
    public function onSale(int $limit = 8): Collection
    {
        return $this->home->onSale($limit);
    }

    /**
     * config('bfpet.b2c.featured_categories') sırasıyla; boşsa
     * en üst seviyedeki görünür kategoriler.
     *
     * @return Collection<int, ProductCategory>
     */
    public function featuredCategories(int $limit = 8): Collection
    {
        $slugs = array_values(array_filter((array) config('bfpet.b2c.featured_categories', [])));
        $query = ProductCategory::query()->where('is_visible', true);

        if ($slugs !== []) {
            return $query->whereIn('slug', $slugs)
                ->get()
                ->sortBy(fn (ProductCategory $category) => array_search($category->slug, $slugs, true))
                ->values()
                ->take($limit);
        }

        return $query->where('depth', 0)
            ->orderBy('position')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }
}
