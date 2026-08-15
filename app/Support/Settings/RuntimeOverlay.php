<?php

declare(strict_types=1);

namespace App\Support\Settings;

/**
 * Veritabanindaki panel ayarlarini config('kosar.*') uzerine yazar.
 * Canli bayraklar bu katalogda yoktur.
 */
final class RuntimeOverlay
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function apply(): void
    {
        foreach (Catalog::fields() as $field) {
            $value = $this->settings->get($field['group'], $field['key']);

            if ($value === null) {
                continue;
            }

            config([$field['config'] => $value]);
        }

        foreach ($this->secretMaps() as $group => $map) {
            foreach ($map as $key => $configKey) {
                $value = $this->settings->get($group, $key);
                if ($value !== null) {
                    config([$configKey => $value]);
                }
            }
        }

        $promoBanners = $this->settings->get('storefront', 'home_promo_banners');
        if (is_array($promoBanners)) {
            config(['kosar.storefront.home.promo_banners' => $promoBanners]);
        }

        $this->applyPreview();
        $this->syncAnnouncementRotator();
    }

    private function applyPreview(): void
    {
        $preview = StorefrontPreview::values();

        if ($preview === null) {
            return;
        }

        $byCompound = [];

        foreach (Catalog::fields() as $field) {
            $byCompound[$field['group'].'.'.$field['key']] = $field;
        }

        foreach ($preview as $compound => $value) {
            if ($compound === '_active' || ! isset($byCompound[$compound])) {
                continue;
            }

            config([$byCompound[$compound]['config'] => $value]);
        }

        config(['kosar.storefront.preview_active' => true]);
    }

    /**
     * Panel tek duyuru alanı yazar; vitrin rotator’ı config listesinden gelir.
     * Ayar veya önizleme doluysa rotator’ı tek mesaja indirger.
     */
    private function syncAnnouncementRotator(): void
    {
        $text = config('kosar.storefront.announcement');

        if (! filled($text)) {
            return;
        }

        $fromSettings = $this->settings->get('storefront', 'announcement');
        $fromPreview = StorefrontPreview::values()['storefront.announcement'] ?? null;

        if ($fromSettings === null && $fromPreview === null) {
            return;
        }

        config([
            'kosar.storefront.announcements' => [[
                'text' => (string) $text,
                'button' => null,
                'url' => (string) config('kosar.storefront.announcement_url', '/'),
            ]],
        ]);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function secretMaps(): array
    {
        return [
            'payments' => [
                'paytr_merchant_id' => 'kosar.payments.paytr.merchant_id',
                'paytr_merchant_key' => 'kosar.payments.paytr.merchant_key',
                'paytr_merchant_salt' => 'kosar.payments.paytr.merchant_salt',
                'paytr_test_mode' => 'kosar.payments.paytr.test_mode',
                'nkolay_client_code' => 'kosar.payments.nkolay.client_code',
                'nkolay_client_username' => 'kosar.payments.nkolay.client_username',
                'nkolay_client_password' => 'kosar.payments.nkolay.client_password',
                'nkolay_secret' => 'kosar.payments.nkolay.secret',
                'nkolay_test_mode' => 'kosar.payments.nkolay.test_mode',
            ],
            'notifications' => [
                'telegram_enabled' => 'kosar.notifications.telegram.enabled',
                'telegram_bot_token' => 'kosar.notifications.telegram.bot_token',
                'telegram_chat_id' => 'kosar.notifications.telegram.chat_id',
            ],
        ];
    }
}
