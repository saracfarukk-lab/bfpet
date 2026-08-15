<?php

declare(strict_types=1);

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Yeni',
            self::Contacted => 'İletişime geçildi',
            self::Closed => 'Kapatıldı',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-blue-100 text-blue-800',
            self::Contacted => 'bg-amber-100 text-amber-800',
            self::Closed => 'bg-ink-100 text-ink-600',
        };
    }
}
