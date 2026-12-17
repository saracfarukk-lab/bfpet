<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\SeoBaseline;
use App\Services\Seo\CanonicalUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class SeoOverviewController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.seo.index', [
            'canonicalHost' => CanonicalUrl::host(),
            'redirectCount' => Redirect::query()->count(),
            'activeRedirectCount' => Redirect::query()->active()->count(),
            'legacyCount' => Redirect::query()->where('source', 'mu-plugin')->count(),
            'shopUrl' => (string) config('kosar.storefront.shop_url', '/toptan/'),
            'sitemapUrl' => CanonicalUrl::absolute('/sitemap.xml'),
            'robotsUrl' => CanonicalUrl::absolute('/robots.txt'),
            'productCount' => Product::query()->where('status', ProductStatus::Published)->count(),
            'productsMissingTitle' => $this->missingSeoTitleCount(Product::query()->where('status', ProductStatus::Published)),
            'productsMissingBarcode' => Product::query()
                ->where('status', ProductStatus::Published)
                ->where(fn (Builder $query) => $query->whereNull('barcode')->orWhere('barcode', ''))
                ->count(),
            'postCount' => Post::query()->where('status', ContentStatus::Published)->count(),
            'postsMissingTitle' => $this->missingSeoTitleCount(Post::query()->where('status', ContentStatus::Published)),
            'magazaRedirect' => Redirect::query()
                ->active()
                ->where('source_path', '/magaza/')
                ->exists(),
            'liveSnapshotCount' => SeoBaseline::query()
                ->where('snapshot', SeoBaseline::SNAPSHOT_LIVE)
                ->count(),
            'laravelSnapshotCount' => SeoBaseline::query()
                ->where('snapshot', SeoBaseline::SNAPSHOT_LARAVEL)
                ->count(),
            'liveSnapshotAt' => SeoBaseline::query()
                ->where('snapshot', SeoBaseline::SNAPSHOT_LIVE)
                ->max('captured_at'),
            'laravelSnapshotAt' => SeoBaseline::query()
                ->where('snapshot', SeoBaseline::SNAPSHOT_LARAVEL)
                ->max('captured_at'),
        ]);
    }

    private function missingSeoTitleCount(Builder $query): int
    {
        return $query
            ->whereDoesntHave('seoMeta', function (Builder $meta): void {
                $meta->whereNotNull('title')->where('title', '!=', '');
            })
            ->count();
    }
}
