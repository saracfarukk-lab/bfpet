<?php

declare(strict_types=1);

namespace App\Support\Settings;

/**
 * Panelden duzenlenebilir vitrin ayarlari.
 *
 * Canli odeme / pazaryeri / Ortak Panel / bildirim bayraklari burada yoktur;
 * onlar yalnizca .env uzerinden acilir.
 *
 * @phpstan-type Field array{
 *     group: string,
 *     key: string,
 *     config: string,
 *     cast: string,
 *     type: 'text'|'textarea'|'url'|'email'|'number'|'checkbox'|'image',
 *     label: string,
 *     help?: string
 * }
 */
final class Catalog
{
    /**
     * @return array<string, list<Field>>
     */
    public static function sections(): array
    {
        return [
            'Vitrin' => [
                [
                    'group' => 'storefront',
                    'key' => 'announcement',
                    'config' => 'kosar.storefront.announcement',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Duyuru şeridi',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'announcement_url',
                    'config' => 'kosar.storefront.announcement_url',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Duyuru bağlantısı',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'logo_url',
                    'config' => 'kosar.storefront.logo_url',
                    'cast' => 'string',
                    'type' => 'image',
                    'label' => 'Logo',
                    'help' => 'Önerilen: SVG veya şeffaf PNG · en az 320×74 px (oran ~4,3:1). Header’da ~160×37 görünür.',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'favicon_url',
                    'config' => 'kosar.storefront.favicon_url',
                    'cast' => 'string',
                    'type' => 'image',
                    'label' => 'Favicon',
                    'help' => 'Önerilen: 512×512 px PNG (veya SVG/ICO). Apple sekme ikonu için kare olmalı.',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'logo_text',
                    'config' => 'kosar.storefront.logo_text',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Logo metni',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'search_placeholder',
                    'config' => 'kosar.storefront.search_placeholder',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Arama yer tutucu',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'hero_heading',
                    'config' => 'kosar.storefront.hero_heading',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Anasayfa H1',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'hero_text',
                    'config' => 'kosar.storefront.hero_text',
                    'cast' => 'string',
                    'type' => 'textarea',
                    'label' => 'Anasayfa giriş metni',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'home_hero_image',
                    'config' => 'kosar.storefront.home.hero_banner.image',
                    'cast' => 'string',
                    'type' => 'image',
                    'label' => 'Hero banner görsel',
                    'help' => 'Önerilen (masaüstü): 1440×740 px. Mobil ayrı: Ana sayfa düzenleyici → 1254×1254 px.',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'home_hero_url',
                    'config' => 'kosar.storefront.home.hero_banner.url',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Hero banner bağlantı',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'home_hero_button',
                    'config' => 'kosar.storefront.home.hero_banner.button',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Hero banner buton',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'home_wide_image',
                    'config' => 'kosar.storefront.home.wide_banner.image',
                    'cast' => 'string',
                    'type' => 'image',
                    'label' => 'Geniş banner görsel',
                    'help' => 'Önerilen (masaüstü): 1220×610 px (2:1). Mobil: Ana sayfa düzenleyici.',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'home_wide_title',
                    'config' => 'kosar.storefront.home.wide_banner.title',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Geniş banner başlık',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'home_wide_url',
                    'config' => 'kosar.storefront.home.wide_banner.url',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Geniş banner bağlantı',
                ],
                [
                    'group' => 'storefront',
                    'key' => 'footer_about',
                    'config' => 'kosar.storefront.footer_about',
                    'cast' => 'string',
                    'type' => 'textarea',
                    'label' => 'Footer açıklama',
                ],
            ],
            'Kurumsal' => [
                [
                    'group' => 'site',
                    'key' => 'organization_name',
                    'config' => 'kosar.site.organization_name',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Firma adı',
                ],
                [
                    'group' => 'site',
                    'key' => 'organization_phone',
                    'config' => 'kosar.site.organization_phone',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Telefon',
                ],
                [
                    'group' => 'site',
                    'key' => 'organization_mobile',
                    'config' => 'kosar.site.organization_mobile',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Mobil',
                ],
                [
                    'group' => 'site',
                    'key' => 'organization_email',
                    'config' => 'kosar.site.organization_email',
                    'cast' => 'string',
                    'type' => 'email',
                    'label' => 'E-posta',
                ],
                [
                    'group' => 'site',
                    'key' => 'organization_address',
                    'config' => 'kosar.site.organization_address',
                    'cast' => 'string',
                    'type' => 'textarea',
                    'label' => 'Adres',
                ],
                [
                    'group' => 'site',
                    'key' => 'whatsapp_number',
                    'config' => 'kosar.site.whatsapp_number',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'WhatsApp numarası',
                    'help' => 'Ülke kodu ile, örn. 905343451073. Canlı bildirim bayrağından bağımsızdır; yalnızca bağlantı üretir.',
                ],
            ],
            'SEO' => [
                [
                    'group' => 'seo',
                    'key' => 'home_title',
                    'config' => 'kosar.seo.home.title',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Anasayfa title',
                    'help' => 'Rank Math kaydı olduğu gibi korunur; boş bırakılırsa config varsayılanı kullanılır.',
                ],
                [
                    'group' => 'seo',
                    'key' => 'home_description',
                    'config' => 'kosar.seo.home.description',
                    'cast' => 'string',
                    'type' => 'textarea',
                    'label' => 'Anasayfa meta description',
                ],
                [
                    'group' => 'seo',
                    'key' => 'default_og_image',
                    'config' => 'kosar.seo.default_og_image',
                    'cast' => 'string',
                    'type' => 'image',
                    'label' => 'Varsayılan paylaşım görseli (OG)',
                    'help' => 'Önerilen: 1200×630 px (1,91:1). Facebook / WhatsApp / X önizlemesi.',
                ],
            ],
            'Kargo' => [
                [
                    'group' => 'shipping',
                    'key' => 'free_shipping_enabled',
                    'config' => 'kosar.shipping.free_shipping_enabled',
                    'cast' => 'bool',
                    'type' => 'checkbox',
                    'label' => 'Ücretsiz kargo aktif',
                ],
                [
                    'group' => 'shipping',
                    'key' => 'free_shipping_min_total',
                    'config' => 'kosar.shipping.free_shipping_min_total',
                    'cast' => 'float',
                    'type' => 'number',
                    'label' => 'Ücretsiz kargo alt limiti (TL)',
                ],
                [
                    'group' => 'shipping',
                    'key' => 'free_shipping_label',
                    'config' => 'kosar.shipping.free_shipping_label',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Ücretsiz kargo etiketi',
                ],
                [
                    'group' => 'shipping',
                    'key' => 'flat_rate_amount',
                    'config' => 'kosar.shipping.flat_rate_amount',
                    'cast' => 'float',
                    'type' => 'number',
                    'label' => 'Standart kargo ücreti (TL)',
                    'help' => 'Ücretsiz kargo şartı sağlanmazsa sepete eklenir.',
                ],
                [
                    'group' => 'shipping',
                    'key' => 'flat_rate_label',
                    'config' => 'kosar.shipping.flat_rate_label',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Standart kargo etiketi',
                ],
            ],
            'Ödeme etiketleri' => [
                [
                    'group' => 'payments',
                    'key' => 'paytr_title',
                    'config' => 'kosar.payments.methods.paytr.title',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'PayTR kart başlığı',
                ],
                [
                    'group' => 'payments',
                    'key' => 'paytr_eft_title',
                    'config' => 'kosar.payments.methods.paytr_eft.title',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'PayTR havale başlığı',
                ],
                [
                    'group' => 'payments',
                    'key' => 'nkolay_title',
                    'config' => 'kosar.payments.methods.nkolay.title',
                    'cast' => 'string',
                    'type' => 'text',
                    'label' => 'Kredi kartı (N Kolay) başlığı',
                ],
            ],
            'E-posta' => [
                [
                    'group' => 'notifications',
                    'key' => 'admin_email',
                    'config' => 'kosar.notifications.mail.admin',
                    'cast' => 'string',
                    'type' => 'email',
                    'label' => 'Sipariş bildirim e-postası',
                    'help' => 'Yeni siparişlerin düşeceği yönetici kutusu.',
                ],
            ],
        ];
    }

    /**
     * @return list<Field>
     */
    public static function fields(): array
    {
        return array_merge(...array_values(self::sections()));
    }
}
