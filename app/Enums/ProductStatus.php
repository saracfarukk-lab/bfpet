<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Taslak',
            self::Published => 'Yayında',
            self::Private => 'Gizli',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-ink-100 text-ink-600',
            self::Published => 'bg-emerald-100 text-emerald-800',
            self::Private => 'bg-amber-100 text-amber-800',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::Published;
    }

    /**
     * WooCommerce post_status karsiligi.
     */
    public static function fromLegacy(string $status): self
    {
        return match ($status) {
            'publish' => self::Published,
            'private' => self::Private,
            default => self::Draft,
        };
    }
}
