<?php

declare(strict_types=1);

namespace App\Support\Admin;

use Closure;
use Illuminate\Support\Facades\Route;

class NavigationItem
{
    /**
     * @param  string|null  $routeName  null ise modul henuz hazir degil demektir.
     * @param  Closure(): int|null  $badgeResolver
     */
    public function __construct(
        public readonly string $label,
        public readonly ?string $routeName,
        public readonly string $permission,
        public readonly string $icon = 'dot',
        public readonly ?string $activePrefix = null,
        public readonly ?Closure $badgeResolver = null,
    ) {}

    public function isReady(): bool
    {
        return $this->routeName !== null && Route::has($this->routeName);
    }

    public function url(): ?string
    {
        return $this->isReady() ? route($this->routeName) : null;
    }

    public function isActive(): bool
    {
        $prefix = $this->activePrefix ?? $this->routeName;

        return $prefix !== null && request()->routeIs($prefix.'*');
    }

    public function badge(): ?int
    {
        if ($this->badgeResolver === null) {
            return null;
        }

        $count = (int) ($this->badgeResolver)();

        return $count > 0 ? $count : null;
    }
}
