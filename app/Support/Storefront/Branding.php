<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Support\Settings\SettingsRepository;

final class Branding
{
    public static function logoUrl(): ?string
    {
        $url = app(SettingsRepository::class)->get('storefront', 'logo_url')
            ?: config('kosar.storefront.logo_url');

        return filled($url) ? (string) $url : null;
    }

    public static function logoText(): string
    {
        return (string) (app(SettingsRepository::class)->get('storefront', 'logo_text')
            ?: config('kosar.storefront.logo_text'));
    }

    public static function faviconUrl(): string
    {
        $url = app(SettingsRepository::class)->get('storefront', 'favicon_url')
            ?: config('kosar.storefront.favicon_url')
            ?: self::logoUrl();

        return filled($url) ? (string) $url : '/favicon.ico';
    }

    /**
     * @return list<string>
     */
    public static function paymentIconUrls(): array
    {
        $fromSettings = app(SettingsRepository::class)->get('storefront', 'payment_icons');

        if (is_array($fromSettings) && $fromSettings !== []) {
            return array_values(array_filter($fromSettings, fn ($url): bool => is_string($url) && $url !== ''));
        }

        return array_values((array) config('kosar.storefront.payment_icons', []));
    }
}
