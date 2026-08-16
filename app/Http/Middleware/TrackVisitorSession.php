<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\VisitorSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitorSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('yonetim') || $request->is('yonetim/*') || $request->is('up') || ! $request->isMethod('GET')) {
            return $response;
        }

        // Skip crawl/infra paths — no human session value; avoids DB writes on sitemap/robots/feed hits.
        if ($this->shouldSkipPath($request)) {
            return $response;
        }

        // Skip known crawlers — preserves analytics for real browsers; reduces crawl TTFB/DB load.
        if ($this->isKnownBot($request)) {
            return $response;
        }

        try {
            $key = $request->cookie('kg_vid') ?: (string) Str::uuid();
            $session = VisitorSession::query()->firstOrNew(['visitor_key' => $key]);
            $session->ip = $request->ip();
            $session->user_agent = Str::limit((string) $request->userAgent(), 500, '');
            $session->customer_id = auth('customer')->id() ?? $session->customer_id;
            $session->landing_path ??= '/'.ltrim($request->path(), '/');
            $session->last_path = '/'.ltrim($request->path(), '/');
            $session->page_views = (int) $session->page_views + 1;
            $session->last_seen_at = now();
            $session->save();

            cookie()->queue(cookie('kg_vid', $key, 60 * 24 * 365));
        } catch (\Throwable) {
            // analytics must never break storefront
        }

        return $response;
    }

    private function shouldSkipPath(Request $request): bool
    {
        $path = strtolower($request->path());

        return $path === 'robots.txt'
            || str_starts_with($path, 'sitemap')
            || str_starts_with($path, 'feeds/')
            || $path === 'feeds';
    }

    private function isKnownBot(Request $request): bool
    {
        $ua = strtolower((string) $request->userAgent());

        if ($ua === '') {
            return false;
        }

        foreach ([
            'googlebot',
            'bingbot',
            'slurp',
            'duckduckbot',
            'baiduspider',
            'yandexbot',
            'facebookexternalhit',
            'twitterbot',
            'linkedinbot',
            'applebot',
            'semrushbot',
            'ahrefsbot',
            'dotbot',
            'petalbot',
            'bytespider',
            'gptbot',
            'claudebot',
            'ccbot',
        ] as $needle) {
            if (str_contains($ua, $needle)) {
                return true;
            }
        }

        return false;
    }
}
