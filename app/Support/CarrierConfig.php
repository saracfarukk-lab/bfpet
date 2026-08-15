<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Settings\SettingsRepository;

final class CarrierConfig
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public static function make(): self
    {
        return app(self::class);
    }

    public function defaultCarrier(): string
    {
        $value = (string) $this->settings->get('shipping', 'default_carrier', 'manual');

        return in_array($value, ['manual', 'dhl'], true) ? $value : 'manual';
    }

    public function isDhlEnabled(): bool
    {
        return (bool) $this->settings->get('shipping', 'dhl_enabled', false)
            || (bool) config('kosar.shipping.dhl.enabled', false);
    }

    public function isDhlSandbox(): bool
    {
        $fromSettings = $this->settings->get('shipping', 'dhl_sandbox', null);

        if ($fromSettings !== null) {
            return (bool) $fromSettings;
        }

        return (bool) config('kosar.shipping.dhl.sandbox', true);
    }

    public function hasDhlApiCredentials(): bool
    {
        return filled($this->dhlValue('client_id')) && filled($this->dhlValue('client_secret'));
    }

    public function dhlValue(string $key, mixed $default = null): mixed
    {
        $setting = $this->settings->get('shipping', 'dhl_'.$key, null);

        if ($setting !== null && $setting !== '') {
            return $setting;
        }

        return config('kosar.shipping.dhl.'.$key, $default);
    }

    /**
     * @return array<string, mixed>
     */
    public function dhlPanelValues(): array
    {
        return [
            'dhl_enabled' => $this->isDhlEnabled(),
            'dhl_sandbox' => $this->isDhlSandbox(),
            'dhl_base_url' => (string) $this->dhlValue('base_url', 'https://api.dhlecommerce.asia'),
            'dhl_client_id' => (string) $this->dhlValue('client_id', ''),
            'dhl_client_secret' => '',
            'dhl_customer_number' => (string) $this->dhlValue('customer_number', ''),
            'dhl_account_number' => (string) $this->dhlValue('account_number', ''),
            'dhl_sender_name' => (string) $this->dhlValue('sender_name', config('app.name')),
            'dhl_sender_phone' => (string) $this->dhlValue('sender_phone', ''),
            'dhl_sender_email' => (string) $this->dhlValue('sender_email', ''),
            'dhl_sender_address' => (string) $this->dhlValue('sender_address', ''),
            'dhl_sender_city' => (string) $this->dhlValue('sender_city', ''),
            'dhl_sender_postal_code' => (string) $this->dhlValue('sender_postal_code', ''),
            'default_carrier' => $this->defaultCarrier(),
            'has_secret' => $this->hasDhlApiCredentials(),
        ];
    }
}
