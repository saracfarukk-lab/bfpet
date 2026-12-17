<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Dealer\DealerAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bayi modunda sepet ve odeme yalnizca onayli bayiye aciktir.
 */
class EnsureDealerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if (DealerAccess::canOrder()) {
            return $next($request);
        }

        if (DealerAccess::current() === null) {
            $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : url()->previous());

            return redirect()
                ->route('account.login')
                ->with('status', 'Fiyatları görmek ve sipariş vermek için bayi girişi yapın.');
        }

        return redirect()
            ->route('account.show')
            ->with('status', 'Bayi hesabınız onaylandığında sipariş verebilirsiniz.');
    }
}
