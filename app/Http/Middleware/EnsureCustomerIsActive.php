<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user('customer');

        if ($customer !== null && ! $customer->is_active) {
            Auth::guard('customer')->logout();

            return redirect()
                ->route('account.login')
                ->withErrors(['email' => 'Hesabınız pasif durumda.']);
        }

        return $next($request);
    }
}
