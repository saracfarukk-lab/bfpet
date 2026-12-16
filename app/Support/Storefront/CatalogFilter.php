<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Dealer\DealerAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class CatalogFilter
{
    public const SORTS = ['featured', 'newest', 'price-asc', 'price-desc'];

    public const PER_PAGE = [8, 16, 24, 32];

    /**
     * @param  list<string>  $categorySlugs
     */
    public function __construct(
        public readonly string $sort,
        public readonly int $perPage,
        public readonly array $categorySlugs,
        public readonly ?float $minPrice,
        public readonly ?float $maxPrice,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $sort = (string) $request->query('sort', 'featured');

        $pricesVisible = DealerAccess::canSeePrices();

        // Bayi modunda fiyat gizliyse fiyata gore siralama/filtre de kapali
        // (aksi halde fiyat dolayli olarak ogrenilebilir).
        if (! in_array($sort, self::SORTS, true) || (! $pricesVisible && str_starts_with($sort, 'price-'))) {
            $sort = 'featured';
        }

        $perPage = (int) $request->query('per_page', (int) config('kosar.storefront.products_per_page'));

        if (! in_array($perPage, self::PER_PAGE, true)) {
            $perPage = (int) config('kosar.storefront.products_per_page');
        }

        $raw = $request->query('filter', []);
        $slugs = [];

        foreach (is_array($raw) ? $raw : explode(',', (string) $raw) as $slug) {
            $slug = trim((string) $slug);

            if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug) === 1) {
                $slugs[] = $slug;
            }
        }

        return new self(
            sort: $sort,
            perPage: $perPage,
            categorySlugs: array_values(array_unique($slugs)),
            minPrice: $pricesVisible ? self::money($request->query('min_price')) : null,
            maxPrice: $pricesVisible ? self::money($request->query('max_price')) : null,
        );
    }

    public function isNarrowed(): bool
    {
        return $this->categorySlugs !== []
            || $this->minPrice !== null
            || $this->maxPrice !== null;
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function apply(Builder $query): Builder
    {
        if ($this->categorySlugs !== []) {
            $ids = $this->selectedCategoryIds();

            if ($ids === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas(
                    'categories',
                    fn ($inner) => $inner->whereIn('product_categories.id', $ids),
                );
            }
        }

        $priceSql = 'COALESCE(products.sale_price, products.regular_price)';

        if ($this->minPrice !== null || $this->maxPrice !== null) {
            $query->where(function (Builder $q): void {
                if ($this->minPrice !== null) {
                    $q->where(function (Builder $min): void {
                        $min->where('products.sale_price', '>=', $this->minPrice)
                            ->orWhere(function (Builder $row): void {
                                $row->whereNull('products.sale_price')
                                    ->where('products.regular_price', '>=', $this->minPrice);
                            });
                    });
                }

                if ($this->maxPrice !== null) {
                    $q->where(function (Builder $max): void {
                        $max->where('products.sale_price', '<=', $this->maxPrice)
                            ->orWhere(function (Builder $row): void {
                                $row->whereNull('products.sale_price')
                                    ->where('products.regular_price', '<=', $this->maxPrice);
                            });
                    });
                }
            });
        }

        return $query;
    }

    /**
     * @return list<int>
     */
    public function selectedCategoryIds(): array
    {
        if ($this->categorySlugs === []) {
            return [];
        }

        $paths = ProductCategory::query()
            ->where('is_visible', true)
            ->whereIn('slug', $this->categorySlugs)
            ->pluck('path');

        if ($paths->isEmpty()) {
            return [];
        }

        return ProductCategory::query()
            ->where(function ($query) use ($paths): void {
                foreach ($paths as $path) {
                    $query->orWhere('path', $path)
                        ->orWhere('path', 'like', $path.'/%');
                }
            })
            ->pluck('id')
            ->all();
    }

    /**
     * Sıralama ve sayfa boyutu formlarında mevcut filtreleri korur.
     *
     * @param  list<string>  $except
     * @return array<string, mixed>
     */
    public function queryExcept(array $except = []): array
    {
        $query = [];

        if ($this->sort !== 'featured' && ! in_array('sort', $except, true)) {
            $query['sort'] = $this->sort;
        }

        if ($this->perPage !== (int) config('kosar.storefront.products_per_page') && ! in_array('per_page', $except, true)) {
            $query['per_page'] = $this->perPage;
        }

        if ($this->categorySlugs !== [] && ! in_array('filter', $except, true)) {
            $query['filter'] = $this->categorySlugs;
        }

        if ($this->minPrice !== null && ! in_array('min_price', $except, true)) {
            $query['min_price'] = $this->minPrice;
        }

        if ($this->maxPrice !== null && ! in_array('max_price', $except, true)) {
            $query['max_price'] = $this->maxPrice;
        }

        return $query;
    }

    private static function money(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        return max(0, round((float) $value, 2));
    }
}
