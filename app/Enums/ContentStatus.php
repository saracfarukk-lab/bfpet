<?php

declare(strict_types=1);

namespace App\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Scheduled = 'scheduled';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Taslak',
            self::Published => 'Yayında',
            self::Scheduled => 'Zamanlanmış',
            self::Private => 'Gizli',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-ink-100 text-ink-600',
            self::Published => 'bg-emerald-100 text-emerald-800',
            self::Scheduled => 'bg-brand-100 text-brand-700',
            self::Private => 'bg-amber-100 text-amber-800',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::Published;
    }

    public static function fromLegacy(string $status): self
    {
        return match ($status) {
            'publish' => self::Published,
            'future' => self::Scheduled,
            'private' => self::Private,
            default => self::Draft,
        };
    }
}
