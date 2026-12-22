<?php

declare(strict_types=1);

namespace App\Support\Auth;

/**
 * Panelin tum yetki katalogu.
 *
 * Yetkiler burada tanimlanir ve `kosar:sync-permissions` ile veritabanina
 * yazilir. Yeni bir panel modulu eklendiginde once buraya kaydedilir.
 */
final class Permissions
{
    public const DASHBOARD_VIEW = 'dashboard.view';

    public const PRODUCTS_VIEW = 'products.view';

    public const PRODUCTS_MANAGE = 'products.manage';

    public const TAXONOMY_MANAGE = 'taxonomy.manage';

    public const INVENTORY_MANAGE = 'inventory.manage';

    public const PRICING_MANAGE = 'pricing.manage';

    public const CAMPAIGNS_MANAGE = 'campaigns.manage';

    public const COUPONS_MANAGE = 'coupons.manage';

    public const CUSTOMERS_VIEW = 'customers.view';

    public const CUSTOMERS_MANAGE = 'customers.manage';

    public const ORDERS_VIEW = 'orders.view';

    public const ORDERS_MANAGE = 'orders.manage';

    public const FIELD_ORDERS = 'field.orders';

    public const PAYMENTS_MANAGE = 'payments.manage';

    public const SHIPMENTS_MANAGE = 'shipments.manage';

    public const INVOICES_MANAGE = 'invoices.manage';

    public const QUOTES_MANAGE = 'quotes.manage';

    public const REVIEWS_MANAGE = 'reviews.manage';

    public const NEWSLETTER_MANAGE = 'newsletter.manage';

    public const EMAIL_TEMPLATES_MANAGE = 'email_templates.manage';

    public const CONTENT_PAGES = 'content.pages';

    public const CONTENT_BLOG = 'content.blog';

    public const CONTENT_MEDIA = 'content.media';

    public const CONTENT_MENUS = 'content.menus';

    public const SEO_MANAGE = 'seo.manage';

    public const REDIRECTS_MANAGE = 'redirects.manage';

    public const INTEGRATIONS_VIEW = 'integrations.view';

    public const MARKETPLACE_VIEW = 'marketplace.view';

    public const MARKETPLACE_MANAGE = 'marketplace.manage';

    public const USERS_MANAGE = 'users.manage';

    public const ROLES_MANAGE = 'roles.manage';

    public const SETTINGS_MANAGE = 'settings.manage';

    public const LOGS_VIEW = 'logs.view';

    /**
     * Gruplanmis yetki katalogu: grup => [yetki => etiket].
     *
     * @return array<string, array<string, string>>
     */
    public static function catalog(): array
    {
        return [
            'Genel' => [
                self::DASHBOARD_VIEW => 'Dashboard görüntüleme',
            ],
            'Katalog' => [
                self::PRODUCTS_VIEW => 'Ürünleri görüntüleme',
                self::PRODUCTS_MANAGE => 'Ürün ve varyasyon yönetimi',
                self::TAXONOMY_MANAGE => 'Kategori, marka ve özellik yönetimi',
                self::INVENTORY_MANAGE => 'Stok yönetimi',
                self::PRICING_MANAGE => 'Fiyat yönetimi (ürün/varyasyon/toplu)',
                self::CAMPAIGNS_MANAGE => 'Kampanya yönetimi',
                self::COUPONS_MANAGE => 'Kupon yönetimi',
            ],
            'Satış' => [
                self::CUSTOMERS_VIEW => 'Müşterileri görüntüleme',
                self::CUSTOMERS_MANAGE => 'Müşteri ve adres yönetimi',
                self::ORDERS_VIEW => 'Siparişleri görüntüleme',
                self::ORDERS_MANAGE => 'Sipariş yönetimi',
                self::FIELD_ORDERS => 'Saha siparişi alma (cari açma ve resimli sipariş ekranı)',
                self::PAYMENTS_MANAGE => 'Ödeme yönetimi',
                self::SHIPMENTS_MANAGE => 'Kargo yönetimi',
                self::INVOICES_MANAGE => 'Kurumsal fatura yönetimi',
                self::QUOTES_MANAGE => 'Teklif ve iletişim mesajları',
                self::REVIEWS_MANAGE => 'Ürün yorumları',
            ],
            'İçerik' => [
                self::CONTENT_PAGES => 'Sayfa yönetimi',
                self::CONTENT_BLOG => 'Blog yönetimi',
                self::CONTENT_MEDIA => 'Medya yönetimi',
                self::CONTENT_MENUS => 'Menü yönetimi',
                self::NEWSLETTER_MANAGE => 'Bülten aboneleri ve kampanyalar',
                self::EMAIL_TEMPLATES_MANAGE => 'E-posta şablonları',
            ],
            'SEO' => [
                self::SEO_MANAGE => 'Meta, canonical, schema ve sitemap',
                self::REDIRECTS_MANAGE => '301 yönlendirme yönetimi',
            ],
            'Entegrasyon' => [
                self::INTEGRATIONS_VIEW => 'Entegrasyon durum merkezini görüntüleme',
                self::MARKETPLACE_VIEW => 'Pazaryeri durumunu görüntüleme',
                self::MARKETPLACE_MANAGE => 'Pazaryeri gönderim ve ayarları',
            ],
            'Sistem' => [
                self::USERS_MANAGE => 'Kullanıcı yönetimi',
                self::ROLES_MANAGE => 'Rol ve yetki yönetimi',
                self::SETTINGS_MANAGE => 'Ayar yönetimi',
                self::LOGS_VIEW => 'İşlem loglarını görüntüleme',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_merge(...array_map(array_keys(...), array_values(self::catalog())));
    }

    /**
     * Onceden tanimli sistem rolleri: rol adi => [etiket, aciklama, yetkiler].
     *
     * @return array<string, array{label: string, description: string, permissions: list<string>|'*'}>
     */
    public static function systemRoles(): array
    {
        return [
            'super-admin' => [
                'label' => 'Süper Yönetici',
                'description' => 'Tüm yetkilere sahiptir ve yetki kontrolünden muaftır.',
                'permissions' => '*',
            ],
            'yonetici' => [
                'label' => 'Yönetici',
                'description' => 'Sistem ayarları dışındaki tüm modülleri yönetir.',
                'permissions' => array_values(array_diff(self::all(), [
                    self::USERS_MANAGE,
                    self::ROLES_MANAGE,
                    self::SETTINGS_MANAGE,
                ])),
            ],
            'satis' => [
                'label' => 'Satış',
                'description' => 'Sipariş, müşteri, kargo, fatura ve teklif işlemleri.',
                'permissions' => [
                    self::DASHBOARD_VIEW,
                    self::PRODUCTS_VIEW,
                    self::CUSTOMERS_VIEW,
                    self::CUSTOMERS_MANAGE,
                    self::ORDERS_VIEW,
                    self::ORDERS_MANAGE,
                    self::FIELD_ORDERS,
                    self::PAYMENTS_MANAGE,
                    self::SHIPMENTS_MANAGE,
                    self::INVOICES_MANAGE,
                    self::QUOTES_MANAGE,
                    self::REVIEWS_MANAGE,
                ],
            ],
            'saha' => [
                'label' => 'Saha Satış',
                'description' => 'Yalnızca saha sipariş ekranı: cari açar ve müşteri adına sipariş girer.',
                'permissions' => [
                    self::FIELD_ORDERS,
                ],
            ],
            'icerik' => [
                'label' => 'İçerik / SEO',
                'description' => 'Sayfa, blog, medya, menü ve SEO yönetimi.',
                'permissions' => [
                    self::DASHBOARD_VIEW,
                    self::PRODUCTS_VIEW,
                    self::CONTENT_PAGES,
                    self::CONTENT_BLOG,
                    self::CONTENT_MEDIA,
                    self::CONTENT_MENUS,
                    self::NEWSLETTER_MANAGE,
                    self::EMAIL_TEMPLATES_MANAGE,
                    self::SEO_MANAGE,
                    self::REDIRECTS_MANAGE,
                ],
            ],
            'depo' => [
                'label' => 'Depo',
                'description' => 'Stok takibi ve sipariş görüntüleme.',
                'permissions' => [
                    self::DASHBOARD_VIEW,
                    self::PRODUCTS_VIEW,
                    self::INVENTORY_MANAGE,
                    self::ORDERS_VIEW,
                    self::SHIPMENTS_MANAGE,
                ],
            ],
        ];
    }

    public static function labelFor(string $permission): string
    {
        foreach (self::catalog() as $permissions) {
            if (isset($permissions[$permission])) {
                return $permissions[$permission];
            }
        }

        return $permission;
    }

    public static function groupFor(string $permission): string
    {
        foreach (self::catalog() as $group => $permissions) {
            if (isset($permissions[$permission])) {
                return $group;
            }
        }

        return 'Diğer';
    }
}
