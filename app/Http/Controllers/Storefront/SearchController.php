<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SearchLog;
use App\Services\Seo\SeoRenderer;
use App\Support\Storefront\ProductQuery;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function __invoke(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $perPage = (int) config('kosar.storefront.products_per_page');
        $sort = (string) $request->query('sort', 'featured');

        $products = $term === ''
            ? new LengthAwarePaginator([], 0, $perPage)
            : ProductQuery::paginate(
                Product::query()
                    ->with(['media', 'brand', 'variations'])
                    ->visibleInSearch()
                    ->search($term),
                $sort,
            );

        if ($term !== '') {
            SearchLog::query()->create([
                'term' => mb_substr($term, 0, 190),
                'results_count' => method_exists($products, 'total') ? (int) $products->total() : $products->count(),
                'ip' => $request->ip(),
            ]);
        }

        return view('site.search', [
            'term' => $term,
            'products' => $products,
            'seo' => $this->seo->utility('Arama', '/ara/', 'noindex, follow'),
        ]);
    }
}
