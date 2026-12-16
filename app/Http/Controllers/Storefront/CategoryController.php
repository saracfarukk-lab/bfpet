<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Services\Seo\SeoRenderer;
use App\Support\Dealer\DealerAccess;
use App\Support\Storefront\CatalogFilter;
use App\Support\Storefront\ProductQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function show(Request $request, string $path): View|RedirectResponse
    {
        $page = max(1, $request->integer('page', 1));

        if ($page > 1) {
            return $this->redirectQueryPagination($request, $path, $page);
        }

        return $this->render($request, $path, 1);
    }

    public function page(Request $request, string $path, int $page): View
    {
        abort_if($page < 2, 404);

        $request->query->set('page', $page);

        return $this->render($request, $path, $page);
    }

    private function render(Request $request, string $path, int $page): View
    {
        $category = ProductCategory::query()
            ->where('is_visible', true)
            ->where('path', trim($path, '/'))
            ->with([
                'image',
                'seoMeta',
                'children' => fn ($query) => $query->where('is_visible', true)->orderBy('position')->orderBy('name'),
            ])
            ->firstOrFail();

        $categoryIds = ProductCategory::query()
            ->where('path', $category->path)
            ->orWhere('path', 'like', $category->path.'/%')
            ->pluck('id');

        $filter = CatalogFilter::fromRequest($request);
        $pricesVisible = DealerAccess::canSeePrices();
        $base = ProductQuery::visible()->whereHas(
            'categories',
            fn ($query) => $query->whereIn('product_categories.id', $categoryIds),
        );

        $bounds = (clone $base)
            ->toBase()
            ->selectRaw('MIN(COALESCE(sale_price, regular_price)) as min_price, MAX(COALESCE(sale_price, regular_price)) as max_price')
            ->first();

        $products = ProductQuery::paginateFiltered(clone $base, $filter);

        if ($page > 1 && ($products->total() === 0 || $page > $products->lastPage())) {
            abort(404);
        }

        $sidebarCategories = $this->sidebarCategories($category);

        return view('site.category', [
            'category' => $category,
            'products' => $products,
            'children' => $category->children,
            'sidebarCategories' => $sidebarCategories,
            'filter' => $filter,
            'priceMin' => $pricesVisible && $bounds?->min_price !== null ? (float) $bounds->min_price : null,
            'priceMax' => $pricesVisible && $bounds?->max_price !== null ? (float) $bounds->max_price : null,
            'crumbs' => $category->ancestorsAndSelf()->load('seoMeta'),
            'paginationBase' => $category->url(),
            'seo' => $this->seo->category($category, $request, $page, $products->lastPage(), $products),
        ]);
    }

    /**
     * Canlı sidebar "Ürün kategorileri": aynı seviye kardeşler; yoksa kök görünür kategoriler.
     *
     * @return Collection<int, ProductCategory>
     */
    private function sidebarCategories(ProductCategory $category)
    {
        if ($category->parent_id) {
            $siblings = ProductCategory::query()
                ->where('is_visible', true)
                ->where('parent_id', $category->parent_id)
                ->orderBy('position')
                ->orderBy('name')
                ->get();

            if ($siblings->isNotEmpty()) {
                return $siblings;
            }
        }

        return ProductCategory::query()
            ->where('is_visible', true)
            ->whereNull('parent_id')
            ->orderBy('position')
            ->orderBy('name')
            ->get();
    }

    private function redirectQueryPagination(Request $request, string $path, int $page): RedirectResponse
    {
        $target = '/'.config('kosar.urls.category_base').'/'.trim($path, '/').'/page/'.$page.'/';
        $query = $request->except('page');

        if ($query !== []) {
            $target .= '?'.http_build_query($query);
        }

        return new RedirectResponse($target, 301);
    }
}
