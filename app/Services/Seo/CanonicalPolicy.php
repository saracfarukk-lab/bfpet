<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Page;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Models\SeoMeta;

/**
 * MU-plugin pillar / yazin kurallari. Kayitli seo.canonical'dan once uygulanir.
 */
class CanonicalPolicy
{
    public function forPage(Page $page, string $selfPath): string
    {
        $mapped = config('kosar.seo.pillar.page_slugs.'.$page->slug);

        if (is_string($mapped) && $mapped !== '') {
            return CanonicalUrl::absolute($mapped);
        }

        return $this->fromMeta($page->seo(), $selfPath);
    }

    public function forPost(Post $post, string $selfPath): string
    {
        $pillar = config('kosar.seo.pillar.post_slugs.'.$post->slug);

        if (is_string($pillar) && $pillar !== '') {
            return CanonicalUrl::absolute($pillar);
        }

        if (str_starts_with($post->slug, 'yazin-')) {
            $evergreen = $this->evergreenPath($post->slug);

            if ($evergreen !== null) {
                return CanonicalUrl::absolute($evergreen);
            }
        }

        return $this->fromMeta($post->seo(), $selfPath);
    }

    public function fromMeta(?SeoMeta $seo, string $selfPath): string
    {
        if ($seo?->exists && filled($seo->canonical)) {
            $canonical = trim((string) $seo->canonical);

            if (str_starts_with($canonical, 'http://') || str_starts_with($canonical, 'https://')) {
                // Rank Math / imported absolute URLs may carry staging or legacy hosts.
                // Prefer path on KOSAR_CANONICAL_HOST — never emit local/staging as production canonical.
                $path = parse_url($canonical, PHP_URL_PATH);

                return CanonicalUrl::absolute(is_string($path) && $path !== '' ? $path : $selfPath);
            }

            return CanonicalUrl::absolute($canonical);
        }

        return CanonicalUrl::absolute($selfPath);
    }

    private function evergreenPath(string $slug): ?string
    {
        $target = config('kosar.seo.yazin_evergreen.'.$slug);

        if (! is_string($target) || $target === '') {
            return null;
        }

        if (str_starts_with($target, 'term:')) {
            $category = ProductCategory::query()
                ->where('is_visible', true)
                ->where('slug', substr($target, 5))
                ->first();

            return $category?->url();
        }

        if (str_starts_with($target, 'page:')) {
            $page = Page::query()
                ->published()
                ->where('slug', substr($target, 5))
                ->first();

            return $page?->url();
        }

        $post = Post::query()
            ->published()
            ->where('slug', $target)
            ->first();

        return $post?->url();
    }
}
