<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Support\Settings\SettingsRepository;

class PaymentCredentials
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function paytrMerchantId(): string
    {
        return $this->firstNonEmpty([
            $this->settings->get('paytr', 'merchant_id'),
            config('kosar.payments.paytr.merchant_id'),
        ]);
    }

    public function paytrMerchantKey(): string
    {
        return $this->firstNonEmpty([
            $this->settings->get('paytr', 'merchant_key'),
            config('kosar.payments.paytr.merchant_key'),
        ]);
    }

    public function paytrMerchantSalt(): string
    {
        return $this->firstNonEmpty([
            $this->settings->get('paytr', 'merchant_salt'),
            config('kosar.payments.paytr.merchant_salt'),
        ]);
    }

    public function nkolaySecret(): string
    {
        return $this->firstNonEmpty([
            $this->settings->get('payments', 'nkolay_secret'),
            $this->settings->get('nkolay', 'secret'),
            config('kosar.payments.nkolay.secret'),
        ]);
    }

    public function nkolaySx(): string
    {
        return $this->firstNonEmpty([
            $this->settings->get('payments', 'nkolay_sx'),
            config('kosar.payments.nkolay.sx'),
        ]);
    }

    /**
     * @param  list<mixed>  $candidates
     */
    private function firstNonEmpty(array $candidates): string
    {
        foreach ($candidates as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '';
    }
}
