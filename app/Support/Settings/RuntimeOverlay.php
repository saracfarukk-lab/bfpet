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

        $this->applyHomeOverlays();
        $this->applyPreview();
        $this->syncAnnouncementRotator();
    }

    /**
     * Anasayfa düzenleyiciden gelen yapılandırılmış bloklar.
     * Config varsayılanları korunur; kayıtlı alanlar üzerine yazılır.
     */
    private function applyHomeOverlays(): void
    {
        $mergeMaps = [
            'home_hero_banner' => 'kosar.storefront.home.hero_banner',
            'home_wide_banner' => 'kosar.storefront.home.wide_banner',
            'home_story' => null,
        ];

        foreach ($mergeMaps as $key => $configKey) {
            $saved = $this->settings->get('storefront', $key);
            if (! is_array($saved)) {
                continue;
            }

            if ($configKey === null) {
                foreach ($saved as $field => $value) {
                    if ($value === null) {
                        continue;
                    }
                    config(["kosar.storefront.home.{$field}" => $value]);
                }

                continue;
            }

            config([$configKey => array_merge((array) config($configKey, []), $saved)]);
        }

        $replaceMaps = [
            'home_promo_banners' => 'kosar.storefront.home.promo_banners',
            'home_testimonials' => 'kosar.storefront.home.testimonials',
            'home_stats' => 'kosar.storefront.home.stats',
            'home_trust' => 'kosar.storefront.trust',
            'home_spots' => 'kosar.storefront.home.spots',
        ];

        foreach ($replaceMaps as $key => $configKey) {
            $saved = $this->settings->get('storefront', $key);
            if (is_array($saved)) {
                config([$configKey => $saved]);
            }
        }

        $stringMaps = [
            'home_testimonials_heading' => 'kosar.storefront.home.testimonials_heading',
            'home_testimonials_intro' => 'kosar.storefront.home.testimonials_intro',
            'home_ev_heading' => 'kosar.storefront.home.ev_heading',
            'home_sanayi_heading' => 'kosar.storefront.home.sanayi_heading',
            'home_remote_heading' => 'kosar.storefront.home.remote_heading',
            'home_usp' => 'kosar.storefront.home.usp',
            'home_consult' => 'kosar.storefront.home.consult',
            'home_lupox_heading' => 'bfpet.b2c.brands.lupox.heading',
            'home_mynx_heading' => 'bfpet.b2c.brands.mynx.heading',
            'home_arrivals_title' => 'bfpet.b2c.listings.arrivals.title',
            'home_bestsellers_title' => 'bfpet.b2c.listings.bestsellers.title',
            'home_campaigns_title' => 'bfpet.b2c.listings.campaigns.title',
        ];

        foreach ($stringMaps as $key => $configKey) {
            $saved = $this->settings->get('storefront', $key);
            if ($saved !== null && $saved !== '') {
                config([$configKey => $saved]);
            }
        }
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
                'nkolay_sx' => 'kosar.payments.nkolay.sx',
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
