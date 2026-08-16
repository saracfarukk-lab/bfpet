<?php

declare(strict_types=1);

namespace App\Enums;

enum ReturnStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Received = 'received';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Talep',
            self::Approved => 'Onaylandı',
            self::Rejected => 'Reddedildi',
            self::Received => 'Ürün alındı',
            self::Refunded => 'İade tamamlandı',
            self::Cancelled => 'İptal',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Requested => 'bg-amber-100 text-amber-800',
            self::Approved, self::Received => 'bg-blue-100 text-blue-800',
            self::Refunded => 'bg-emerald-100 text-emerald-800',
            self::Rejected, self::Cancelled => 'bg-red-100 text-red-700',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Requested, self::Approved, self::Received], true);
    }

    public function countsTowardReturnedQty(): bool
    {
        return in_array($this, [self::Approved, self::Received, self::Refunded], true);
    }
}
