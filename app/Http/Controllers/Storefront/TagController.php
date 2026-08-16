<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductTag;
use App\Services\Seo\SeoRenderer;
use App\Support\Storefront\CatalogFilter;
use App\Support\Storefront\ProductQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function show(Request $request, string $slug): View
    {
        $tag = ProductTag::query()
            ->where('slug', $slug)
            ->with('seoMeta')
            ->firstOrFail();

        $filter = CatalogFilter::fromRequest($request);

        $products = ProductQuery::paginateFiltered(
            ProductQuery::visible()->whereHas(
                'tags',
                fn ($query) => $query->whereKey($tag->id),
            ),
            $filter,
        );

        return view('site.tag', [
            'tag' => $tag,
            'products' => $products,
            'filter' => $filter,
            'seo' => $this->seo->tag($tag, $request, $products->total() === 0),
        ]);
    }
}
