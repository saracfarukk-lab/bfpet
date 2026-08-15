<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ödeme bekliyor',
            self::Processing => 'Hazırlanıyor',
            self::OnHold => 'Beklemede',
            self::Completed => 'Tamamlandı',
            self::Cancelled => 'İptal edildi',
            self::Refunded => 'İade edildi',
            self::Failed => 'Başarısız',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Processing => 'bg-blue-100 text-blue-800',
            self::OnHold => 'bg-ink-100 text-ink-700',
            self::Completed => 'bg-emerald-100 text-emerald-800',
            self::Cancelled, self::Failed => 'bg-red-100 text-red-700',
            self::Refunded => 'bg-purple-100 text-purple-800',
        };
    }

    /**
     * Stogun dususte sayildigi durumlar.
     */
    public function consumesStock(): bool
    {
        return in_array($this, [self::Processing, self::OnHold, self::Completed], true);
    }

    /**
     * Kaynak kural: Ortak Panel ve Telegram yalnizca bu durumlarda tetiklenir.
     * Pending ve failed siparisler gonderilmez.
     */
    public function triggersFulfilmentNotifications(): bool
    {
        return in_array($this, [self::Processing, self::OnHold, self::Completed], true);
    }

    public static function fromLegacy(string $status): self
    {
        return match (ltrim($status, 'wc-')) {
            'processing' => self::Processing,
            'on-hold' => self::OnHold,
            'completed' => self::Completed,
            'cancelled' => self::Cancelled,
            'refunded' => self::Refunded,
            'failed' => self::Failed,
            default => self::Pending,
        };
    }
}
