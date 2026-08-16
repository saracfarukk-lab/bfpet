<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Enums\InquiryStatus;
use App\Enums\QuoteStatus;
use App\Enums\ReturnStatus;
use App\Models\BulkQuote;
use App\Models\Cart;
use App\Models\ContactInquiry;
use App\Models\OrderReturn;
use App\Models\ProductReview;
use App\Models\User;
use App\Support\Auth\Permissions;

/**
 * Panel menüsü — operasyon IA (Katalog / Satış / Pazarlama / Kanallar / …).
 * Route name ve permission sözleşmeleri korunur; yalnızca gruplama değişir.
 */
class Navigation
{
    /**
     * @return array<string, list<NavigationItem>>
     */
    public function all(): array
    {
        return [
            'Genel' => [
                new NavigationItem('Özet', 'admin.dashboard', Permissions::DASHBOARD_VIEW, 'home'),
            ],
            'Katalog' => [
                new NavigationItem('Ürünler', 'admin.products.index', Permissions::PRODUCTS_VIEW, 'box'),
                new NavigationItem('Toplu güncelleme', 'admin.products.bulk-update', Permissions::PRODUCTS_MANAGE, 'layers'),
                new NavigationItem('CSV içe aktar', 'admin.products.import', Permissions::PRODUCTS_MANAGE, 'layers'),
                new NavigationItem('Kategoriler', 'admin.product-categories.index', Permissions::TAXONOMY_MANAGE, 'folder'),
                new NavigationItem('Markalar', 'admin.brands.index', Permissions::TAXONOMY_MANAGE, 'tag'),
                new NavigationItem('Ürün etiketleri', 'admin.product-tags.index', Permissions::TAXONOMY_MANAGE, 'hash'),
                new NavigationItem('Özellikler', 'admin.attributes.index', Permissions::TAXONOMY_MANAGE, 'sliders'),
                new NavigationItem('Stok ve fiyat', 'admin.inventory.index', Permissions::INVENTORY_MANAGE, 'layers'),
            ],
            'Satış' => [
                new NavigationItem('Siparişler', 'admin.orders.index', Permissions::ORDERS_VIEW, 'cart', 'admin.orders.'),
                new NavigationItem(
                    'İadeler',
                    'admin.returns.index',
                    Permissions::ORDERS_VIEW,
                    'receipt',
                    'admin.returns.',
                    fn (): int => OrderReturn::query()
                        ->whereIn('status', [
                            ReturnStatus::Requested->value,
                            ReturnStatus::Approved->value,
                            ReturnStatus::Received->value,
                        ])
                        ->count(),
                ),
                new NavigationItem('Ödemeler', 'admin.payments.index', Permissions::PAYMENTS_MANAGE, 'card'),
                new NavigationItem('Kargo', 'admin.shipments.index', Permissions::SHIPMENTS_MANAGE, 'truck'),
                new NavigationItem('Kurumsal fatura', 'admin.invoices.index', Permissions::INVOICES_MANAGE, 'receipt'),
                new NavigationItem(
                    'Toplu alım teklifleri',
                    'admin.quotes.index',
                    Permissions::QUOTES_MANAGE,
                    'quote',
                    'admin.quotes.',
                    fn (): int => BulkQuote::query()->where('status', QuoteStatus::New)->count(),
                ),
            ],
            'Müşteriler' => [
                new NavigationItem('Müşteri hesapları', 'admin.customers.index', Permissions::CUSTOMERS_VIEW, 'users', 'admin.customers.'),
                new NavigationItem('Müşteri grupları', 'admin.customer-groups.index', Permissions::CUSTOMERS_VIEW, 'users', 'admin.customer-groups.'),
                new NavigationItem(
                    'Yorumlar',
                    'admin.reviews.index',
                    Permissions::REVIEWS_MANAGE,
                    'star',
                    'admin.reviews.',
                    fn (): int => ProductReview::query()->where('approved', false)->count(),
                ),
                new NavigationItem(
                    'İletişim mesajları',
                    'admin.contact-messages.index',
                    Permissions::QUOTES_MANAGE,
                    'mail',
                    'admin.contact-messages.',
                    fn (): int => ContactInquiry::query()->where('status', InquiryStatus::New)->count(),
                ),
            ],
            'Pazarlama' => [
                new NavigationItem('Kampanyalar', 'admin.campaigns.index', Permissions::CAMPAIGNS_MANAGE, 'percent', 'admin.campaigns.'),
                new NavigationItem('Otomatik kampanyalar', 'admin.promotions.index', Permissions::CAMPAIGNS_MANAGE, 'percent', 'admin.promotions.'),
                new NavigationItem('Kuponlar', 'admin.coupons.index', Permissions::COUPONS_MANAGE, 'ticket'),
                new NavigationItem('Bülten', 'admin.newsletter.index', Permissions::NEWSLETTER_MANAGE, 'mail', 'admin.newsletter.'),
                new NavigationItem('E-posta şablonları', 'admin.email-templates.index', Permissions::EMAIL_TEMPLATES_MANAGE, 'mail', 'admin.email-templates.'),
            ],
            'Kanallar' => [
                new NavigationItem('Pazaryerleri', 'admin.marketplace.index', Permissions::MARKETPLACE_VIEW, 'store', 'admin.marketplace.'),
                new NavigationItem('Ortak Panel', 'admin.common-panel.index', Permissions::COMMON_PANEL_VIEW, 'link'),
                new NavigationItem('Durum merkezi', 'admin.integrations.index', Permissions::COMMON_PANEL_VIEW, 'link'),
                new NavigationItem('Ödeme entegrasyonu', 'admin.integrations.payment.index', Permissions::SETTINGS_MANAGE, 'card', 'admin.integrations.payment.'),
                new NavigationItem('Kargo entegrasyonu', 'admin.integrations.shipping.edit', Permissions::SETTINGS_MANAGE, 'truck', 'admin.integrations.shipping.'),
                new NavigationItem('Bildirimler', 'admin.integrations.telegram.edit', Permissions::SETTINGS_MANAGE, 'mail', 'admin.integrations.telegram.'),
            ],
            'İçerik' => [
                new NavigationItem('Vitrin merkezi', 'admin.storefront-hub', Permissions::DASHBOARD_VIEW, 'image', 'admin.storefront-hub'),
                new NavigationItem('Ana sayfa düzenleyici', 'admin.home-banners.builder', Permissions::CONTENT_PAGES, 'image', 'admin.home-banners.'),
                new NavigationItem('Tema yönetimi', 'admin.theme.edit', Permissions::SETTINGS_MANAGE, 'cog', 'admin.theme.'),
                new NavigationItem('Sayfalar', 'admin.pages.index', Permissions::CONTENT_PAGES, 'page'),
                new NavigationItem('Blog', 'admin.posts.index', Permissions::CONTENT_BLOG, 'pen'),
                new NavigationItem('Blog taksonomisi', 'admin.post-taxonomy.index', Permissions::CONTENT_BLOG, 'hash'),
                new NavigationItem('Menüler', 'admin.menus.index', Permissions::CONTENT_MENUS, 'menu'),
                new NavigationItem('Medya', 'admin.media.index', Permissions::CONTENT_MEDIA, 'image'),
                new NavigationItem('Referans projeler', 'admin.project-references.index', Permissions::CONTENT_PAGES, 'page', 'admin.project-references.'),
            ],
            'Raporlar' => [
                new NavigationItem('Satış raporu', 'admin.reports.sales', Permissions::ORDERS_VIEW, 'list', 'admin.reports.'),
                new NavigationItem('Müşteri hareketleri', 'admin.analytics.index', Permissions::ORDERS_VIEW, 'list'),
                new NavigationItem('Arama analitiği', 'admin.search-analytics.index', Permissions::ORDERS_VIEW, 'search'),
                new NavigationItem(
                    'Terk edilen sepetler',
                    'admin.analytics.abandoned-carts',
                    Permissions::ORDERS_VIEW,
                    'cart',
                    null,
                    fn (): int => Cart::query()
                        ->whereHas('items')
                        ->where('last_activity_at', '<', now()->subHours(2))
                        ->count(),
                ),
            ],
            'SEO' => [
                new NavigationItem('Meta ve Schema', 'admin.seo.index', Permissions::SEO_MANAGE, 'search'),
                new NavigationItem('Yönlendirmeler', 'admin.redirects.index', Permissions::REDIRECTS_MANAGE, 'arrow'),
            ],
            'Sistem' => [
                new NavigationItem('Profil', 'admin.profile.edit', Permissions::DASHBOARD_VIEW, 'user'),
                new NavigationItem('Site ayarları', 'admin.settings.edit', Permissions::SETTINGS_MANAGE, 'cog'),
                new NavigationItem('Görsel optimizasyonu', 'admin.performance.images', Permissions::SETTINGS_MANAGE, 'image'),
                new NavigationItem('Site hızı', 'admin.performance.pagespeed', Permissions::SETTINGS_MANAGE, 'search'),
                new NavigationItem('Site yedekleri', 'admin.site-backups.index', Permissions::SETTINGS_MANAGE, 'shield'),
                new NavigationItem('Kullanıcılar', 'admin.users.index', Permissions::USERS_MANAGE, 'user'),
                new NavigationItem('Roller ve yetkiler', 'admin.roles.index', Permissions::ROLES_MANAGE, 'shield'),
                new NavigationItem('İşlem logları', 'admin.activity-logs.index', Permissions::LOGS_VIEW, 'list'),
            ],
        ];
    }

    /**
     * @return array<string, list<NavigationItem>>
     */
    public function for(User $user): array
    {
        $visible = [];

        foreach ($this->all() as $group => $items) {
            $allowed = array_values(array_filter(
                $items,
                fn (NavigationItem $item): bool => $user->hasPermission($item->permission),
            ));

            if ($allowed !== []) {
                $visible[$group] = $allowed;
            }
        }

        return $visible;
    }
}
