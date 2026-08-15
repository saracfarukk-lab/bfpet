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
}
