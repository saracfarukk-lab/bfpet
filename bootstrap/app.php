<?php

use App\Http\Middleware\ApplyRuntimeSettings;
use App\Http\Middleware\EnsureCustomerIsActive;
use App\Http\Middleware\EnsureDealerApproved;
use App\Http\Middleware\EnsureTrailingSlash;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RedirectLegacySearch;
use App\Http\Middleware\ResolveRedirects;
use App\Http\Middleware\TrackVisitorSession;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->group(__DIR__.'/../routes/admin.php');

            Route::middleware('web')
                ->group(__DIR__.'/../routes/field.php');

            Route::middleware('web')
                ->group(__DIR__.'/../routes/storefront.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ApplyRuntimeSettings::class,
            EnsureTrailingSlash::class,
            ResolveRedirects::class,
            RedirectLegacySearch::class,
            TrackVisitorSession::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'customer.active' => EnsureCustomerIsActive::class,
            'dealer.approved' => EnsureDealerApproved::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'odeme/paytr/bildirim',
            'odeme/nkolay/*',
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('yonetim', 'yonetim/*', 'saha', 'saha/*')) {
                return route('admin.login');
            }

            return route('account.login');
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            if ($request->is('yonetim') || $request->is('yonetim/*')) {
                $user = $request->user();

                return $user instanceof User ? $user->homeUrl() : route('admin.dashboard');
            }

            return route('account.show');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
