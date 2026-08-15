<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\UrlMap;
use App\Services\Seo\RedirectResolver;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveRedirects
{
    public function __construct(private readonly RedirectResolver $resolver) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        if ($this->shouldSkip($path)) {
            return $next($request);
        }

        $redirect = $this->resolver->find($path);

        if ($redirect === null) {
            return $next($request);
        }

        $redirect->recordHit();

        if ((int) $redirect->status_code === 410 || $redirect->target_path === null) {
            abort(410);
        }

        $target = $redirect->resolveTarget(UrlMap::normalize($path));

        if ($target === null || UrlMap::normalize($target) === UrlMap::normalize($path)) {
            return $next($request);
        }

        if (! str_starts_with($target, 'http://') && ! str_starts_with($target, 'https://')) {
            $target = UrlMap::normalize($target);
        }

        return new RedirectResponse($target, (int) $redirect->status_code);
    }

    private function shouldSkip(string $path): bool
    {
        if ($path === '/' || str_contains(basename($path), '.')) {
            return true;
        }

        foreach (['yonetim', 'up', 'storage', 'livewire', 'build'] as $prefix) {
            if ($path === '/'.$prefix || str_starts_with($path, '/'.$prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
