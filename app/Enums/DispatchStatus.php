<?php

declare(strict_types=1);

namespace App\Enums;

enum DispatchStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Kuyrukta',
            self::Sent => 'Gönderildi',
            self::Failed => 'Başarısız',
            self::Skipped => 'Atlandı',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Sent => 'bg-emerald-100 text-emerald-800',
            self::Failed => 'bg-red-100 text-red-700',
            self::Skipped => 'bg-ink-100 text-ink-600',
        };
    }
}
