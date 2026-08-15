<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Paytr = 'paytr';
    case PaytrEft = 'paytr_eft';
    case Nkolay = 'nkolay';

    public function title(): string
    {
        return (string) config("kosar.payments.methods.{$this->value}.title", $this->value);
    }

    public function gateway(): string
    {
        return match ($this) {
            self::Nkolay => 'nkolay',
            default => 'paytr',
        };
    }

    public function isEft(): bool
    {
        return $this === self::PaytrEft;
    }

    public function paidOrderStatus(): OrderStatus
    {
        return $this->isEft() ? OrderStatus::OnHold : OrderStatus::Processing;
    }

    public function isEnabled(): bool
    {
        return (bool) config("kosar.payments.methods.{$this->value}.enabled", false);
    }

    /**
     * @return list<self>
     */
    public static function enabled(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $method): bool => $method->isEnabled(),
        ));
    }

    /**
     * @return list<string>
     */
    public static function enabledValues(): array
    {
        return array_map(fn (self $method): string => $method->value, self::enabled());
    }
}
