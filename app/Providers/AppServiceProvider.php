<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Services\Pricing\DealerPricing;
use App\Support\Auth\Permissions;
use App\Support\Dealer\DealerAccess;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // İstek başına tek örnek: grup/özel fiyat önbelleği liste sayfalarında paylaşılır.
        $this->app->scoped(DealerPricing::class);
    }

    public function boot(): void
    {
        $this->registerPermissionGates();

        // @pricesVisible ... @else ... @endpricesVisible
        Blade::if('pricesVisible', fn (): bool => DealerAccess::canSeePrices());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Yetki katalogundaki her madde bir Gate olur; boylece route ve Blade
     * tarafinda standart can: / @can kullanilabilir.
     */
    private function registerPermissionGates(): void
    {
        Gate::before(function (mixed $user): ?bool {
            return $user instanceof User && $user->isSuperAdmin() && $user->is_active ? true : null;
        });

        foreach (Permissions::all() as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->hasPermission($permission));
        }
    }
}
