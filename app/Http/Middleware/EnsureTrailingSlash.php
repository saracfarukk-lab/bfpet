<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * WooCommerce sondaki "/" duzenini kullanir. GET istekleri bu kalipla
 * hizalanir; yonetim paneli ve dosya uzantili yollar dokunulmaz.
 */
class EnsureTrailingSlash
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('kosar.urls.trailing_slash')) {
            return $next($request);
        }

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = (string) (parse_url($request->getRequestUri(), PHP_URL_PATH) ?: $request->getPathInfo());

        if (str_ends_with($path, '/') && str_contains(basename(rtrim($path, '/')), '.')) {
            return $this->redirect($request, rtrim($path, '/'));
        }

        if ($path === '/' || str_ends_with($path, '/') || str_contains(basename($path), '.')) {
            return $next($request);
        }

        if ($this->shouldSkip($path)) {
            return $next($request);
        }

        return $this->redirect($request, $path.'/');
    }

    private function redirect(Request $request, string $target): RedirectResponse
    {
        $query = $request->getQueryString();

        return new RedirectResponse(
            $query !== null && $query !== '' ? $target.'?'.$query : $target,
            301,
        );
    }

    private function shouldSkip(string $path): bool
    {
        $skip = ['yonetim', 'saha', 'up', 'storage', 'livewire', 'build', 'vendor'];

        foreach ($skip as $prefix) {
            if ($path === '/'.$prefix || str_starts_with($path, '/'.$prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
