<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Seo\CanonicalUrl;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        if ((bool) config('kosar.seo.force_noindex')) {
            $body = implode("\n", [
                'User-agent: *',
                'Disallow: /',
                '',
                '# KOSAR_FORCE_NOINDEX=true — staging / cutover öncesi tarama kapalı',
                '',
            ]);

            return response($body, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
        ];

        foreach (config('kosar.seo.robots_disallow') as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.CanonicalUrl::absolute('/sitemap_index.xml');
        $lines[] = 'Sitemap: '.CanonicalUrl::absolute('/sitemap.xml');
        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
