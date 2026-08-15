<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Models\SeoMeta;

final class Document
{
    public static function title(?string $title = null): string
    {
        $site = (string) config('kosar.site.organization_name');

        if ($title === null || $title === '') {
            return $site;
        }

        return $title.' · '.$site;
    }

    public static function robots(?SeoMeta $seo = null, bool $forceNoindex = false): string
    {
        if ($forceNoindex) {
            return 'noindex, nofollow';
        }

        return $seo?->exists ? $seo->robotsDirective() : 'index, follow';
    }
}
