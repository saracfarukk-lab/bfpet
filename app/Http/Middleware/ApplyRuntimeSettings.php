<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Settings\RuntimeOverlay;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyRuntimeSettings
{
    public function __construct(private readonly RuntimeOverlay $overlay) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->overlay->apply();

        return $next($request);
    }
}
