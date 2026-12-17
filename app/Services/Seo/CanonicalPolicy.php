<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Page;
use App\Models\Post;
use App\Models\SeoMeta;

/**
 * Sayfa ve yazilarin canonical adresi: kayitli seo.canonical, yoksa kendi yolu.
 */
class CanonicalPolicy
{
    public function forPage(Page $page, string $selfPath): string
    {
        return $this->fromMeta($page->seo(), $selfPath);
    }

    public function forPost(Post $post, string $selfPath): string
    {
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
}
