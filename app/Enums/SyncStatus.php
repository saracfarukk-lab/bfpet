<?php

declare(strict_types=1);

namespace App\Enums;

enum SyncStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Sent = 'sent';
    case Error = 'error';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Gönderilmedi',
            self::Pending => 'Sonuç bekleniyor',
            self::Sent => 'Gönderildi',
            self::Error => 'Hata',
            self::Skipped => 'Atlandı',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::None => 'bg-ink-100 text-ink-600',
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Sent => 'bg-emerald-100 text-emerald-800',
            self::Error => 'bg-red-100 text-red-700',
            self::Skipped => 'bg-ink-100 text-ink-600',
        };
    }

    public function needsFollowUp(): bool
    {
        return in_array($this, [self::Pending, self::Error], true);
    }
}
