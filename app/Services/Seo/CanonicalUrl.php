<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\UrlMap;

final class CanonicalUrl
{
    public static function host(): string
    {
        return rtrim((string) config('kosar.site.canonical_host'), '/');
    }

    public static function absolute(string $path): string
    {
        $path = UrlMap::normalize($path);

        return self::host().$path;
    }

    public static function home(): string
    {
        return self::host().'/';
    }
}
