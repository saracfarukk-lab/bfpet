<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * WordPress arama parametresi (?s=) Laravel arama yoluna 301 gider.
 * ResolveRedirects yalnizca path bakar; anasayfa / bu yuzden burada yakalanir.
 */
class RedirectLegacySearch
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        if (! $request->query->has('s')) {
            return $next($request);
        }

        if ($this->shouldSkip($request->getPathInfo())) {
            return $next($request);
        }

        $term = trim((string) $request->query('s'));
        $target = route('search', $term !== '' ? ['q' => $term] : []);

        return new RedirectResponse($target, 301);
    }

    private function shouldSkip(string $path): bool
    {
        foreach (['yonetim', 'up', 'storage', 'livewire', 'build'] as $prefix) {
            if ($path === '/'.$prefix || str_starts_with($path, '/'.$prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
