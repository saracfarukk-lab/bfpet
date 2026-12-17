<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Installments\InstallmentTable;
use App\Services\Pricing\DealerPricing;
use App\Services\Seo\ProductFaqGenerator;
use App\Services\Seo\SeoRenderer;
use App\Support\Dealer\DealerAccess;
use App\Support\Storefront\ProductQuery;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly ProductFaqGenerator $faqs,
        private readonly InstallmentTable $installments,
    ) {}

    public function show(string $slug): View
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'media',
                'brand',
                'categories',
                'tags',
                'variations.image',
                'productAttributes.attribute',
                'productAttributes.values',
                'seoMeta.ogImage',
                'reviews' => fn ($query) => $query->where('approved', true)->latest('id')->limit(20),
            ])
            ->firstOrFail();

        $categoryIds = $product->categories->pluck('id');

        $related = $categoryIds->isEmpty()
            ? collect()
            : ProductQuery::visible()
                ->whereKeyNot($product->id)
                ->whereHas('categories', fn ($query) => $query->whereIn('product_categories.id', $categoryIds))
                ->limit(4)
                ->get();

        $pricesVisible = DealerAccess::canSeePrices();
        $price = $pricesVisible ? (float) (app(DealerPricing::class)->catalogPrice($product) ?? 0) : 0.0;
        $primaryCategory = $product->categories
            ->sortByDesc(fn ($category) => strlen((string) $category->path))
            ->first();

        return view('site.product', [
            'product' => $product,
            'related' => $related,
            'faqItems' => $this->faqs->items($product),
            'installmentRows' => $pricesVisible ? $this->installments->rows($price) : [],
            'installmentBanks' => $pricesVisible ? $this->installments->bankTables($price) : [],
            'breadcrumbItems' => $this->breadcrumbItems($product, $primaryCategory),
            'seo' => $this->seo->product($product),
        ]);
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    private function breadcrumbItems(Product $product, mixed $primaryCategory): array
    {
        $items = [
            ['label' => 'Ürünler', 'url' => config('kosar.storefront.shop_url', '/urun-kategori/vantilator/')],
        ];

        if ($primaryCategory !== null) {
            foreach ($primaryCategory->ancestorsAndSelf() as $node) {
                $node->loadMissing('seoMeta');
                $items[] = [
                    'label' => $node->seo()->breadcrumb_title ?: $node->name,
                    'url' => $node->url(),
                ];
            }
        }

        $items[] = [
            'label' => $product->seo()->breadcrumb_title ?: $product->name,
        ];

        return $items;
    }
}
