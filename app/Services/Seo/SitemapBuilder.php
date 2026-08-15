<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;

class SitemapBuilder
{
    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public function index(): array
    {
        return [
            ['loc' => CanonicalUrl::absolute('/sitemap-pages.xml')],
            ['loc' => CanonicalUrl::absolute('/sitemap-posts.xml')],
            ['loc' => CanonicalUrl::absolute('/sitemap-products.xml')],
            ['loc' => CanonicalUrl::absolute('/sitemap-categories.xml')],
            ['loc' => CanonicalUrl::absolute('/sitemap-post-categories.xml')],
        ];
    }

    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public function pages(): array
    {
        $urls = [[
            'loc' => CanonicalUrl::home(),
            'lastmod' => now()->toAtomString(),
        ]];

        Page::query()
            ->published()
            ->with('seoMeta')
            ->orderBy('id')
            ->each(function (Page $page) use (&$urls): void {
                if ($page->seo()->exists && ! $page->seo()->is_indexable) {
                    return;
                }

                $urls[] = [
                    'loc' => CanonicalUrl::absolute($page->url()),
                    'lastmod' => $page->updated_at?->toAtomString(),
                ];
            });

        $urls[] = [
            'loc' => CanonicalUrl::absolute('/blog/'),
        ];

        return $urls;
    }

    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public function posts(): array
    {
        $urls = [];

        Post::query()
            ->published()
            ->with('seoMeta')
            ->orderBy('id')
            ->each(function (Post $post) use (&$urls): void {
                if ($post->seo()->exists && ! $post->seo()->is_indexable) {
                    return;
                }

                $urls[] = [
                    'loc' => CanonicalUrl::absolute($post->url()),
                    'lastmod' => $post->updated_at?->toAtomString(),
                ];
            });

        return $urls;
    }

    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public function products(): array
    {
        $urls = [];

        Product::query()
            ->visibleInCatalog()
            ->with('seoMeta')
            ->orderBy('id')
            ->each(function (Product $product) use (&$urls): void {
                if ($product->seo()->exists && ! $product->seo()->is_indexable) {
                    return;
                }

                $urls[] = [
                    'loc' => CanonicalUrl::absolute($product->url()),
                    'lastmod' => $product->updated_at?->toAtomString(),
                ];
            });

        return $urls;
    }

    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public function categories(): array
    {
        $urls = [];

        ProductCategory::query()
            ->where('is_visible', true)
            ->with('seoMeta')
            ->orderBy('path')
            ->each(function (ProductCategory $category) use (&$urls): void {
                if ($category->seo()->exists && ! $category->seo()->is_indexable) {
                    return;
                }

                $urls[] = [
                    'loc' => CanonicalUrl::absolute($category->url()),
                    'lastmod' => $category->updated_at?->toAtomString(),
                ];
            });

        return $urls;
    }

    /**
     * @return list<array{loc: string, lastmod?: string}>
     */
    public function postCategories(): array
    {
        $urls = [];

        PostCategory::query()
            ->whereHas('posts', fn ($query) => $query->published())
            ->with('seoMeta')
            ->orderBy('slug')
            ->each(function (PostCategory $category) use (&$urls): void {
                if ($category->seo()->exists && ! $category->seo()->is_indexable) {
                    return;
                }

                $urls[] = [
                    'loc' => CanonicalUrl::absolute('/category/'.$category->slug.'/'),
                    'lastmod' => $category->updated_at?->toAtomString(),
                ];
            });

        return $urls;
    }

    /**
     * @param  list<array{loc: string, lastmod?: string}>  $entries
     */
    public function renderUrlset(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($entries as $entry) {
            $xml .= '  <url>'."\n";
            $xml .= '    <loc>'.e($entry['loc']).'</loc>'."\n";

            if (! empty($entry['lastmod'])) {
                $xml .= '    <lastmod>'.e($entry['lastmod']).'</lastmod>'."\n";
            }

            $xml .= '  </url>'."\n";
        }

        return $xml."</urlset>\n";
    }

    /**
     * @param  list<array{loc: string, lastmod?: string}>  $entries
     */
    public function renderIndex(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($entries as $entry) {
            $xml .= '  <sitemap>'."\n";
            $xml .= '    <loc>'.e($entry['loc']).'</loc>'."\n";
            $xml .= '  </sitemap>'."\n";
        }

        return $xml."</sitemapindex>\n";
    }
}
