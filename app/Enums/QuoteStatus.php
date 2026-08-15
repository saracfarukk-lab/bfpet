<?php

declare(strict_types=1);

namespace App\Enums;

enum QuoteStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Yeni',
            self::Contacted => 'İletişime geçildi',
            self::Quoted => 'Teklif verildi',
            self::Won => 'Kazanıldı',
            self::Lost => 'Kaybedildi',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-blue-100 text-blue-800',
            self::Contacted => 'bg-amber-100 text-amber-800',
            self::Quoted => 'bg-purple-100 text-purple-800',
            self::Won => 'bg-emerald-100 text-emerald-800',
            self::Lost => 'bg-ink-100 text-ink-600',
        };
    }
}
