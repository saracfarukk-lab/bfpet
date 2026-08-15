<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Authorized = 'authorized';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Bekliyor',
            self::Authorized => 'Provizyon alındı',
            self::Paid => 'Ödendi',
            self::Failed => 'Başarısız',
            self::Refunded => 'İade edildi',
            self::Cancelled => 'İptal edildi',
        };
    }

    public function isSettled(): bool
    {
        return $this === self::Paid;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Authorized => 'bg-blue-100 text-blue-800',
            self::Paid => 'bg-emerald-100 text-emerald-800',
            self::Failed, self::Cancelled => 'bg-red-100 text-red-700',
            self::Refunded => 'bg-purple-100 text-purple-800',
        };
    }
}
