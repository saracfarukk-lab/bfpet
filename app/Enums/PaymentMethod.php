<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\Customer;

enum PaymentMethod: string
{
    case Paytr = 'paytr';
    case PaytrEft = 'paytr_eft';
    case Nkolay = 'nkolay';
    case OnAccount = 'on_account';
    case FieldCollection = 'field_collection';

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

    /**
     * Cari hesaba yaz: online odeme alinmaz, tutar bayinin cari hesabina borc yazilir.
     */
    public function isOnAccount(): bool
    {
        return $this === self::OnAccount;
    }

    /**
     * Online ödeme alınmayan yöntemler: tahsilatı ofis elle işaretler.
     */
    public function isOffline(): bool
    {
        return in_array($this, [self::OnAccount, self::FieldCollection], true);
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
            fn (self $method): bool => $method->isEnabled() && ! $method->isOffline(),
        ));
    }

    /**
     * Vitrinde gosterilecek yontemler. Cari hesap yalnizca limiti olan bayiye acilir.
     *
     * @return list<self>
     */
    public static function availableFor(?Customer $customer): array
    {
        $methods = self::enabled();

        if (self::OnAccount->isEnabled() && $customer !== null && (float) $customer->credit_limit > 0) {
            array_unshift($methods, self::OnAccount);
        }

        return $methods;
    }

    /**
     * @return list<string>
     */
    public static function availableValuesFor(?Customer $customer): array
    {
        return array_map(fn (self $method): string => $method->value, self::availableFor($customer));
    }

    /**
     * @return list<string>
     */
    public static function enabledValues(): array
    {
        return array_map(fn (self $method): string => $method->value, self::enabled());
    }
}
