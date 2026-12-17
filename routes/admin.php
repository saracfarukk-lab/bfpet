<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AbandonedCartController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminSearchController;
use App\Http\Controllers\Admin\AiController;
use App\Http\Controllers\Admin\AiIntegrationController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\BulkProductUpdateController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CommonPanelController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerGroupController;
use App\Http\Controllers\Admin\CustomerGroupPriceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\HomeBannerController;
use App\Http\Controllers\Admin\IntegrationSettingsController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MarketplaceController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderReturnController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentIntegrationController;
use App\Http\Controllers\Admin\PerformanceController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PostTaxonomyController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductTagController;
use App\Http\Controllers\Admin\ProductVariationController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectReferenceController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\QuoteController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Admin\SearchAnalyticsController;
use App\Http\Controllers\Admin\SeoOverviewController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\ShippingIntegrationController;
use App\Http\Controllers\Admin\SiteBackupController;
use App\Http\Controllers\Admin\StorefrontHubController;
use App\Http\Controllers\Admin\TelegramIntegrationController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\UserController;
use App\Support\Auth\Permissions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Yonetim paneli
|--------------------------------------------------------------------------
|
| /yonetim onekiyle sunulur. Bu onek magaza URL kaliplariyla (/urun,
| /urun-kategori, /sepet, /odeme, /hesabim) cakismaz.
|
*/

Route::prefix('yonetim')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('giris', [LoginController::class, 'show'])->name('login');
        Route::post('giris', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'active'])->group(function (): void {
        Route::post('cikis', [LoginController::class, 'destroy'])->name('logout');

        Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('/', DashboardController::class)
            ->middleware('can:'.Permissions::DASHBOARD_VIEW)
            ->name('dashboard');

        Route::get('ara', AdminSearchController::class)->name('search');

        /*
        |----------------------------------------------------------------------
        | Katalog
        |----------------------------------------------------------------------
        */

        // Listeleme ve varyasyon ekrani goruntuleme yetkisiyle acilir;
        // yazma islemleri ayrica products.manage ister.
        Route::middleware('can:'.Permissions::PRODUCTS_VIEW)->group(function (): void {
            Route::get('urunler/disa-aktar', [ProductController::class, 'export'])
                ->name('products.export');

            Route::resource('urunler', ProductController::class)
                ->parameters(['urunler' => 'product'])
                ->names('products')
                ->only(['index', 'edit']);

            Route::get('urunler/{product}/varyasyonlar', [ProductVariationController::class, 'index'])
                ->name('products.variations.index');

            Route::get('urunler/{product}/gecmis', [ProductController::class, 'history'])
                ->name('products.history');
        });

        Route::middleware('can:'.Permissions::PRODUCTS_MANAGE)->group(function (): void {
            Route::get('urunler/toplu-guncelleme', [BulkProductUpdateController::class, 'index'])
                ->name('products.bulk-update');
            Route::post('urunler/toplu-guncelleme/onizleme', [BulkProductUpdateController::class, 'preview'])
                ->name('products.bulk-update.preview');
            Route::post('urunler/toplu-guncelleme', [BulkProductUpdateController::class, 'apply'])
                ->name('products.bulk-update.apply');
            Route::post('urunler/toplu-guncelleme/csv', [BulkProductUpdateController::class, 'applyCsv'])
                ->name('products.bulk-update.csv');

            Route::get('urunler/ice-aktar', [ProductImportController::class, 'create'])
                ->name('products.import');
            Route::get('urunler/ice-aktar/sablon', [ProductImportController::class, 'template'])
                ->name('products.import.template');
            Route::post('urunler/ice-aktar', [ProductImportController::class, 'store'])
                ->name('products.import.store');

            Route::resource('urunler', ProductController::class)
                ->parameters(['urunler' => 'product'])
                ->names('products')
                ->only(['create', 'store', 'update', 'destroy']);

            Route::delete('urunler/{product}/galeri/{media}', [ProductController::class, 'destroyGalleryMedia'])
                ->name('products.gallery.destroy');

            Route::post('urunler/{product}/kopyala', [ProductController::class, 'duplicate'])
                ->name('products.duplicate');

            Route::prefix('urunler/{product}/varyasyonlar')->name('products.variations.')->group(function (): void {
                Route::post('/', [ProductVariationController::class, 'store'])->name('store');
                Route::put('/', [ProductVariationController::class, 'updateMany'])->name('update');
                Route::delete('{variation}', [ProductVariationController::class, 'destroy'])->name('destroy');
            });
        });

        Route::middleware('can:'.Permissions::TAXONOMY_MANAGE)->group(function (): void {
            Route::resource('kategoriler', ProductCategoryController::class)
                ->parameters(['kategoriler' => 'productCategory'])
                ->names('product-categories')
                ->except('show');

            Route::resource('markalar', BrandController::class)
                ->parameters(['markalar' => 'brand'])
                ->names('brands')
                ->except('show');

            Route::resource('urun-etiketleri', ProductTagController::class)
                ->parameters(['urun-etiketleri' => 'productTag'])
                ->names('product-tags')
                ->except('show');

            Route::resource('ozellikler', AttributeController::class)
                ->parameters(['ozellikler' => 'attribute'])
                ->names('attributes')
                ->except('show');
        });

        /*
        |----------------------------------------------------------------------
        | Icerik
        |----------------------------------------------------------------------
        */

        Route::get('vitrin', StorefrontHubController::class)->name('storefront-hub');

        // Goruntu secici urun/icerik/ayar formlarinda kullanilir; yukleme
        // ayar veya medya yetkisiyle acilir.
        Route::get('medya', [MediaController::class, 'index'])->name('media.index');
        Route::post('medya', [MediaController::class, 'store'])->name('media.store');

        Route::middleware('can:'.Permissions::CONTENT_MEDIA)->group(function (): void {
            Route::put('medya/{media}', [MediaController::class, 'update'])->name('media.update');
            Route::delete('medya/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
        });

        Route::middleware('can:'.Permissions::CONTENT_PAGES)->group(function (): void {
            Route::resource('sayfalar', PageController::class)
                ->parameters(['sayfalar' => 'page'])
                ->names('pages')
                ->except('show');
        });

        Route::middleware('can:'.Permissions::CONTENT_BLOG)->group(function (): void {
            Route::resource('blog', PostController::class)
                ->parameters(['blog' => 'post'])
                ->names('posts')
                ->except('show');

            Route::prefix('blog-taksonomi')->name('post-taxonomy.')->group(function (): void {
                Route::get('/', [PostTaxonomyController::class, 'index'])->name('index');
                Route::post('kategoriler', [PostTaxonomyController::class, 'storeCategory'])->name('categories.store');
                Route::put('kategoriler/{category}', [PostTaxonomyController::class, 'updateCategory'])->name('categories.update');
                Route::delete('kategoriler/{category}', [PostTaxonomyController::class, 'destroyCategory'])->name('categories.destroy');
                Route::post('etiketler', [PostTaxonomyController::class, 'storeTag'])->name('tags.store');
                Route::delete('etiketler/{tag}', [PostTaxonomyController::class, 'destroyTag'])->name('tags.destroy');
            });
        });

        Route::middleware('can:'.Permissions::CONTENT_MENUS)->group(function (): void {
            Route::resource('menuler', MenuController::class)
                ->parameters(['menuler' => 'menu'])
                ->names('menus')
                ->only(['index', 'store', 'edit', 'update', 'destroy']);
        });

        /*
        |----------------------------------------------------------------------
        | Satış
        |----------------------------------------------------------------------
        */

        Route::middleware('can:'.Permissions::ORDERS_VIEW)->group(function (): void {
            Route::get('siparisler', [OrderController::class, 'index'])->name('orders.index');
            Route::get('siparisler/disa-aktar', [OrderController::class, 'export'])->name('orders.export');
            Route::get('iadeler', [OrderReturnController::class, 'index'])->name('returns.index');
            Route::get('raporlar/satis', SalesReportController::class)->name('reports.sales');
            Route::get('analiz/terk-edilen-sepetler', [AbandonedCartController::class, 'index'])
                ->name('analytics.abandoned-carts');
            Route::get('musteri-hareketleri', [AnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('arama-analitigi', [SearchAnalyticsController::class, 'index'])->name('search-analytics.index');
        });

        Route::middleware('can:'.Permissions::ORDERS_MANAGE)->group(function (): void {
            Route::delete('musteri-hareketleri/yarim-sepet/{cart}', [AnalyticsController::class, 'destroyAbandonedCart'])
                ->name('analytics.abandoned-carts.destroy');
        });

        Route::middleware('can:'.Permissions::ORDERS_MANAGE)->group(function (): void {
            Route::get('siparisler/yeni', [OrderController::class, 'create'])->name('orders.create');
            Route::post('siparisler', [OrderController::class, 'store'])->name('orders.store');
            Route::post('siparisler/toplu', [OrderController::class, 'bulk'])->name('orders.bulk');
            Route::delete('siparisler/toplu-sil', [OrderController::class, 'bulkDestroy'])->name('orders.bulk-destroy');
            Route::get('siparisler/{order}/duzenle', [OrderController::class, 'edit'])->name('orders.edit');
            Route::put('siparisler/{order}', [OrderController::class, 'update'])->name('orders.update');
            Route::delete('siparisler/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
            Route::get('siparisler/{order}/kargo-etiketi', [OrderController::class, 'shippingLabel'])->name('orders.shipping-label');
            Route::post('siparisler/{order}/odeme-hatirlat', [OrderController::class, 'paymentReminder'])->name('orders.payment-reminder');
            Route::post('siparisler/{order}/cari-tahsil', [OrderController::class, 'markOnAccountPaid'])->name('orders.on-account-paid');
            Route::put('siparisler/{order}/durum', [OrderController::class, 'updateStatus'])->name('orders.status');
            Route::post('siparisler/{order}/notlar', [OrderController::class, 'storeNote'])->name('orders.notes.store');
            Route::post('siparisler/{order}/bildirim', [OrderController::class, 'resendNotification'])->name('orders.notify');
            Route::get('iadeler/yeni', [OrderReturnController::class, 'create'])->name('returns.create');
            Route::post('iadeler', [OrderReturnController::class, 'store'])->name('returns.store');
            Route::post('iadeler/{orderReturn}/onayla', [OrderReturnController::class, 'approve'])->name('returns.approve');
            Route::post('iadeler/{orderReturn}/reddet', [OrderReturnController::class, 'reject'])->name('returns.reject');
            Route::post('iadeler/{orderReturn}/alindi', [OrderReturnController::class, 'receive'])->name('returns.receive');
            Route::post('iadeler/{orderReturn}/tamamla', [OrderReturnController::class, 'complete'])->name('returns.complete');
            Route::post('iadeler/{orderReturn}/iptal', [OrderReturnController::class, 'cancel'])->name('returns.cancel');
        });

        Route::middleware('can:'.Permissions::ORDERS_VIEW)->group(function (): void {
            Route::get('siparisler/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('iadeler/{orderReturn}', [OrderReturnController::class, 'show'])->name('returns.show');
        });

        Route::middleware('can:'.Permissions::INVOICES_MANAGE)->group(function (): void {
            Route::get('faturalar', [OrderController::class, 'invoices'])->name('invoices.index');
            Route::get('siparisler/{order}/fatura', [OrderController::class, 'invoice'])->name('orders.invoice');
        });

        Route::middleware('can:'.Permissions::SHIPMENTS_MANAGE)->group(function (): void {
            Route::get('kargo', [ShipmentController::class, 'index'])->name('shipments.index');
            Route::post('siparisler/{order}/kargo', [OrderController::class, 'storeShipment'])->name('orders.shipments.store');
            Route::post('siparisler/{order}/kargo/planla', [OrderController::class, 'planShipment'])->name('orders.shipments.plan');
            Route::post('siparisler/{order}/kargo/{shipment}/gonder', [OrderController::class, 'dispatchShipment'])->name('orders.shipments.dispatch');
            Route::post('siparisler/{order}/kargo/{shipment}/senkron', [OrderController::class, 'syncShipment'])->name('orders.shipments.sync');
            Route::get('siparisler/{order}/kargo/{shipment}/etiket', [OrderController::class, 'downloadShipmentLabel'])->name('orders.shipments.label');
        });

        Route::middleware('can:'.Permissions::PAYMENTS_MANAGE)->group(function (): void {
            Route::get('odemeler', [PaymentController::class, 'index'])->name('payments.index');
        });

        /*
        |----------------------------------------------------------------------
        | Entegrasyon
        |----------------------------------------------------------------------
        */

        Route::middleware('can:'.Permissions::COMMON_PANEL_VIEW)->group(function (): void {
            Route::get('entegrasyonlar', IntegrationSettingsController::class)->name('integrations.index');
            Route::get('ortak-panel', [CommonPanelController::class, 'index'])->name('common-panel.index');
        });

        Route::post('ai/slug', [AiController::class, 'slug'])->name('ai.slug');
        Route::post('ai/meta', [AiController::class, 'meta'])->name('ai.meta');
        Route::post('ai/generate', [AiController::class, 'generate'])->name('ai.generate');

        Route::middleware('can:'.Permissions::COMMON_PANEL_MANAGE)->group(function (): void {
            Route::post('ortak-panel/{dispatch}/tekrar', [CommonPanelController::class, 'retry'])->name('common-panel.retry');
            Route::post('siparisler/{order}/ortak-panel', [CommonPanelController::class, 'sendOrder'])->name('orders.common-panel');
        });

        Route::middleware('can:'.Permissions::MARKETPLACE_VIEW)->group(function (): void {
            Route::get('pazaryerleri', [MarketplaceController::class, 'index'])->name('marketplace.index');
            Route::get('pazaryerleri/kuyruk', [MarketplaceController::class, 'queue'])->name('marketplace.queue');
            Route::get('pazaryerleri/urunler', [MarketplaceController::class, 'products'])->name('marketplace.products');
            Route::get('pazaryerleri/siparisler', [MarketplaceController::class, 'orders'])->name('marketplace.orders');
            Route::get('pazaryerleri/esleme', [MarketplaceController::class, 'mappings'])->name('marketplace.mappings');
            Route::get('pazaryerleri/esleme/disa-aktar', [MarketplaceController::class, 'exportMappings'])->name('marketplace.mappings.export');
            Route::get('pazaryerleri/hazirlik', [MarketplaceController::class, 'readiness'])->name('marketplace.readiness');
            Route::get('pazaryerleri/senkron-loglari', [MarketplaceController::class, 'logs'])->name('marketplace.logs');
            Route::get('pazaryerleri/lojistik', [MarketplaceController::class, 'logisticsForm'])->name('marketplace.logistics');
            Route::get('pazaryerleri/ozellikler', [MarketplaceController::class, 'attributes'])->name('marketplace.attributes');
            Route::get('pazaryerleri/{account}/duzenle', [MarketplaceController::class, 'edit'])->name('marketplace.edit');
        });

        Route::middleware('can:'.Permissions::MARKETPLACE_MANAGE)->group(function (): void {
            Route::post('pazaryerleri/kuyruk/coz', [MarketplaceController::class, 'resolveQueue'])->name('marketplace.queue.resolve');
            Route::put('pazaryerleri/{account}', [MarketplaceController::class, 'update'])->name('marketplace.update');
            Route::post('pazaryerleri/{account}/test', [MarketplaceController::class, 'testConnection'])->name('marketplace.test');
            Route::post('pazaryerleri/{account}/fiyat-stok', [MarketplaceController::class, 'syncPriceStock'])->name('marketplace.sync-price-stock');
            Route::post('pazaryerleri/{account}/siparisler', [MarketplaceController::class, 'fetchOrders'])->name('marketplace.fetch-orders');
            Route::post('pazaryerleri/urunler', [MarketplaceController::class, 'mapProduct'])->name('marketplace.products.store');
            Route::post('pazaryerleri/urunler/toplu-tekrar', [MarketplaceController::class, 'bulkRetry'])->name('marketplace.products.bulk-retry');
            Route::post('pazaryerleri/urunler/{row}/gonder', [MarketplaceController::class, 'pushProduct'])->name('marketplace.products.push');
            Route::post('pazaryerleri/urunler/{row}/tekrar', [MarketplaceController::class, 'retryProduct'])->name('marketplace.products.retry');
            Route::post('pazaryerleri/lojistik', [MarketplaceController::class, 'logisticsImport'])->name('marketplace.logistics.import');
            Route::post('pazaryerleri/esleme/ice-aktar', [MarketplaceController::class, 'importMappings'])->name('marketplace.mappings.import');
            Route::post('pazaryerleri/esleme/kategoriler', [MarketplaceController::class, 'storeCategoryMap'])->name('marketplace.mappings.categories.store');
            Route::delete('pazaryerleri/esleme/kategoriler/{map}', [MarketplaceController::class, 'destroyCategoryMap'])->name('marketplace.mappings.categories.destroy');
            Route::post('pazaryerleri/esleme/markalar', [MarketplaceController::class, 'storeBrandMap'])->name('marketplace.mappings.brands.store');
            Route::delete('pazaryerleri/esleme/markalar/{map}', [MarketplaceController::class, 'destroyBrandMap'])->name('marketplace.mappings.brands.destroy');
            Route::post('pazaryerleri/ozellikler', [MarketplaceController::class, 'storeAttribute'])->name('marketplace.attributes.store');
            Route::delete('pazaryerleri/ozellikler/{attribute}', [MarketplaceController::class, 'destroyAttribute'])->name('marketplace.attributes.destroy');
        });

        Route::middleware('can:'.Permissions::CUSTOMERS_VIEW)->group(function (): void {
            Route::get('musteriler', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('musteriler/disa-aktar', [CustomerController::class, 'export'])->name('customers.export');
            Route::get('musteri-gruplari', [CustomerGroupController::class, 'index'])->name('customer-groups.index');
            Route::get('musteri-gruplari/{customerGroup}/fiyatlar', [CustomerGroupPriceController::class, 'index'])->name('customer-groups.prices.index');
            Route::get('musteriler/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        });

        Route::middleware('can:'.Permissions::CUSTOMERS_MANAGE)->group(function (): void {
            Route::post('musteriler/{customer}/durum', [CustomerController::class, 'toggle'])->name('customers.toggle');
            Route::post('musteriler/{customer}/bayi-onayla', [CustomerController::class, 'approve'])->name('customers.approve');
            Route::post('musteriler/{customer}/bayi-reddet', [CustomerController::class, 'reject'])->name('customers.reject');
            Route::post('musteriler/{customer}/pazarlama', [CustomerController::class, 'toggleMarketing'])->name('customers.marketing');
            Route::put('musteriler/{customer}/not', [CustomerController::class, 'updateNote'])->name('customers.note');
            Route::put('musteriler/{customer}/gruplar', [CustomerController::class, 'syncGroups'])->name('customers.groups');
            Route::put('musteriler/{customer}/cari-limit', [CustomerController::class, 'updateCreditLimit'])->name('customers.credit-limit');
            Route::post('musteri-gruplari', [CustomerGroupController::class, 'store'])->name('customer-groups.store');
            Route::put('musteri-gruplari/{customerGroup}', [CustomerGroupController::class, 'update'])->name('customer-groups.update');
            Route::delete('musteri-gruplari/{customerGroup}', [CustomerGroupController::class, 'destroy'])->name('customer-groups.destroy');
            Route::post('musteri-gruplari/{customerGroup}/fiyatlar', [CustomerGroupPriceController::class, 'store'])->name('customer-groups.prices.store');
            Route::delete('musteri-gruplari/{customerGroup}/fiyatlar/{price}', [CustomerGroupPriceController::class, 'destroy'])->scopeBindings()->name('customer-groups.prices.destroy');
        });

        Route::middleware('can:'.Permissions::REVIEWS_MANAGE)->group(function (): void {
            Route::get('yorumlar', [ReviewController::class, 'index'])->name('reviews.index');
            Route::patch('yorumlar/{review}/onayla', [ReviewController::class, 'approve'])->name('reviews.approve');
            Route::delete('yorumlar/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
        });

        Route::middleware('can:'.Permissions::NEWSLETTER_MANAGE)->group(function (): void {
            Route::get('bulten', [NewsletterController::class, 'index'])->name('newsletter.index');
            Route::post('bulten/aboneler/{subscriber}/durum', [NewsletterController::class, 'toggle'])->name('newsletter.toggle');
            Route::delete('bulten/aboneler/{subscriber}', [NewsletterController::class, 'destroy'])->name('newsletter.destroy');
            Route::post('bulten/kampanya', [NewsletterController::class, 'storeCampaign'])->name('newsletter.campaigns.store');
            Route::get('bulten/kampanya/{campaign}/duzenle', [NewsletterController::class, 'editCampaign'])->name('newsletter.campaigns.edit');
            Route::put('bulten/kampanya/{campaign}', [NewsletterController::class, 'updateCampaign'])->name('newsletter.campaigns.update');
            Route::get('bulten/kampanya/{campaign}/onizle', [NewsletterController::class, 'previewCampaign'])->name('newsletter.campaigns.preview');
            Route::post('bulten/kampanya/{campaign}/test', [NewsletterController::class, 'testCampaign'])->name('newsletter.campaigns.test');
            Route::post('bulten/kampanya/{campaign}/gonder', [NewsletterController::class, 'sendCampaign'])->name('newsletter.campaigns.send');
            Route::delete('bulten/kampanya/{campaign}', [NewsletterController::class, 'destroyCampaign'])->name('newsletter.campaigns.destroy');
        });

        Route::middleware('can:'.Permissions::EMAIL_TEMPLATES_MANAGE)->group(function (): void {
            Route::get('eposta-sablonlari', [EmailTemplateController::class, 'index'])->name('email-templates.index');
            Route::get('eposta-sablonlari/yeni', [EmailTemplateController::class, 'create'])->name('email-templates.create');
            Route::post('eposta-sablonlari', [EmailTemplateController::class, 'store'])->name('email-templates.store');
            Route::get('eposta-sablonlari/{emailTemplate}/duzenle', [EmailTemplateController::class, 'edit'])->name('email-templates.edit');
            Route::get('eposta-sablonlari/{emailTemplate}/onizle', [EmailTemplateController::class, 'preview'])->name('email-templates.preview');
            Route::put('eposta-sablonlari/{emailTemplate}', [EmailTemplateController::class, 'update'])->name('email-templates.update');
        });

        Route::middleware('can:'.Permissions::QUOTES_MANAGE)->group(function (): void {
            Route::get('teklifler', [QuoteController::class, 'index'])->name('quotes.index');
            Route::get('teklifler/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
            Route::put('teklifler/{quote}', [QuoteController::class, 'update'])->name('quotes.update');

            Route::get('iletisim-mesajlari', [QuoteController::class, 'inquiries'])->name('contact-messages.index');
            Route::get('iletisim-mesajlari/{inquiry}', [QuoteController::class, 'showInquiry'])->name('contact-messages.show');
            Route::put('iletisim-mesajlari/{inquiry}', [QuoteController::class, 'updateInquiry'])->name('contact-messages.update');
            Route::delete('iletisim-mesajlari/{inquiry}', [QuoteController::class, 'destroyInquiry'])->name('contact-messages.destroy');

            // Eski route adlari
            Route::get('iletisim-eski', [QuoteController::class, 'inquiries'])->name('quotes.inquiries');
            Route::get('iletisim-eski/{inquiry}', [QuoteController::class, 'showInquiry'])->name('quotes.inquiries.show');
            Route::put('iletisim-eski/{inquiry}', [QuoteController::class, 'updateInquiry'])->name('quotes.inquiries.update');
        });

        Route::middleware('can:'.Permissions::INVENTORY_MANAGE)->group(function (): void {
            Route::get('stok', [InventoryController::class, 'index'])->name('inventory.index');
            Route::get('stok/disa-aktar', [InventoryController::class, 'export'])->name('inventory.export');
            Route::post('stok/{product}', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        });

        Route::middleware('can:'.Permissions::CAMPAIGNS_MANAGE)->group(function (): void {
            Route::get('kampanyalar', [CampaignController::class, 'index'])->name('campaigns.index');
            Route::post('kampanyalar/uygula', [CampaignController::class, 'apply'])->name('campaigns.apply');
            Route::post('kampanyalar/bitir', [CampaignController::class, 'end'])->name('campaigns.end');
            Route::post('kampanyalar/{product}/one-cikar', [CampaignController::class, 'feature'])->name('campaigns.feature');

            Route::resource('otomatik-kampanyalar', PromotionController::class)
                ->parameters(['otomatik-kampanyalar' => 'promotion'])
                ->names('promotions')
                ->except('show');
        });

        Route::middleware('can:'.Permissions::COUPONS_MANAGE)->group(function (): void {
            Route::resource('kuponlar', CouponController::class)
                ->parameters(['kuponlar' => 'coupon'])
                ->names('coupons')
                ->except('show');
        });

        /*
        |----------------------------------------------------------------------
        | SEO
        |----------------------------------------------------------------------
        */

        Route::middleware('can:'.Permissions::SEO_MANAGE)->group(function (): void {
            Route::get('seo', SeoOverviewController::class)->name('seo.index');
        });

        Route::middleware('can:'.Permissions::REDIRECTS_MANAGE)->group(function (): void {
            Route::post('yonlendirmeler/senkron', [RedirectController::class, 'sync'])->name('redirects.sync');
            Route::resource('yonlendirmeler', RedirectController::class)
                ->parameters(['yonlendirmeler' => 'redirect'])
                ->names('redirects')
                ->except('show');
        });

        /*
        |----------------------------------------------------------------------
        | Sistem
        |----------------------------------------------------------------------
        */

        Route::middleware('can:'.Permissions::USERS_MANAGE)->group(function (): void {
            Route::resource('kullanicilar', UserController::class)
                ->parameters(['kullanicilar' => 'user'])
                ->names('users')
                ->except('show');
        });

        Route::middleware('can:'.Permissions::ROLES_MANAGE)->group(function (): void {
            Route::resource('roller', RoleController::class)
                ->parameters(['roller' => 'role'])
                ->names('roles')
                ->except('show');
        });

        Route::middleware('can:'.Permissions::LOGS_VIEW)->group(function (): void {
            Route::get('islem-loglari', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        });

        Route::middleware('can:'.Permissions::CONTENT_PAGES)->group(function (): void {
            Route::get('bannerlar/duzenleyici', [HomeBannerController::class, 'builder'])->name('home-banners.builder');
            Route::post('bannerlar/kaydet', [HomeBannerController::class, 'save'])->name('home-banners.save');

            Route::resource('referanslar', ProjectReferenceController::class)
                ->parameters(['referanslar' => 'projectReference'])
                ->names('project-references')
                ->except('show');
        });

        Route::middleware('can:'.Permissions::SETTINGS_MANAGE)->group(function (): void {
            Route::get('ayarlar', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('ayarlar', [SettingController::class, 'update'])->name('settings.update');
            Route::post('ayarlar/smtp-test', [SettingController::class, 'testSmtp'])->name('settings.smtp-test');
            Route::match(['post', 'put'], 'onizleme', [SettingController::class, 'previewStart'])->name('preview.start');
            Route::post('onizleme/kapat', [SettingController::class, 'previewStop'])->name('preview.stop');

            Route::get('tema', [ThemeController::class, 'edit'])->name('theme.edit');
            Route::post('tema', [ThemeController::class, 'update'])->name('theme.update');
            Route::post('tema/onizle', [ThemeController::class, 'preview'])->name('theme.preview');
            Route::post('tema/onizle/kapat', [ThemeController::class, 'clearPreview'])->name('theme.preview.clear');
            Route::post('tema/preset', [ThemeController::class, 'applyPreset'])->name('theme.preset');
            Route::post('tema/sifirla', [ThemeController::class, 'reset'])->name('theme.reset');
            Route::post('tema/yedek', [ThemeController::class, 'createBackup'])->name('theme.backup.store');
            Route::post('tema/yedek/geri-yukle', [ThemeController::class, 'restoreBackup'])->name('theme.backup.restore');
            Route::post('tema/yedek/sil', [ThemeController::class, 'deleteBackup'])->name('theme.backup.destroy');

            Route::prefix('entegrasyonlar')->name('integrations.')->group(function (): void {
                Route::get('ai', [AiIntegrationController::class, 'edit'])->name('ai.edit');
                Route::put('ai', [AiIntegrationController::class, 'update'])->name('ai.update');

                Route::get('odeme', [PaymentIntegrationController::class, 'index'])->name('payment.index');
                Route::get('odeme/paytr', [PaymentIntegrationController::class, 'editPaytr'])->name('payment.paytr');
                Route::put('odeme/paytr', [PaymentIntegrationController::class, 'updatePaytr'])->name('payment.paytr.update');
                Route::get('odeme/nkolay', [PaymentIntegrationController::class, 'editNkolay'])->name('payment.nkolay');
                Route::put('odeme/nkolay', [PaymentIntegrationController::class, 'updateNkolay'])->name('payment.nkolay.update');

                Route::get('kargo', [ShippingIntegrationController::class, 'edit'])->name('shipping.edit');
                Route::put('kargo', [ShippingIntegrationController::class, 'update'])->name('shipping.update');
                Route::post('kargo/dhl/test', [ShippingIntegrationController::class, 'testDhl'])->name('shipping.dhl.test');

                Route::get('bildirimler/telegram', [TelegramIntegrationController::class, 'edit'])->name('telegram.edit');
                Route::put('bildirimler/telegram', [TelegramIntegrationController::class, 'update'])->name('telegram.update');
                Route::post('bildirimler/telegram/test', [TelegramIntegrationController::class, 'test'])->name('telegram.test');
            });

            Route::get('performans/gorseller', [PerformanceController::class, 'images'])->name('performance.images');
            Route::post('performans/gorseller/optimize', [PerformanceController::class, 'optimize'])->name('performance.images.optimize');
            Route::get('performans/site-hizi', [PerformanceController::class, 'pagespeed'])->name('performance.pagespeed');
            Route::post('performans/site-hizi/olc', [PerformanceController::class, 'runPagespeed'])->name('performance.pagespeed.run');

            Route::get('site-yedekleri', [SiteBackupController::class, 'index'])->name('site-backups.index');
            Route::post('site-yedekleri', [SiteBackupController::class, 'store'])->name('site-backups.store');
            Route::post('site-yedekleri/yukle', [SiteBackupController::class, 'upload'])->name('site-backups.upload');
            Route::get('site-yedekleri/indir', [SiteBackupController::class, 'download'])->name('site-backups.download');
            Route::post('site-yedekleri/geri-yukle', [SiteBackupController::class, 'restore'])->name('site-backups.restore');
            Route::delete('site-yedekleri', [SiteBackupController::class, 'destroy'])->name('site-backups.destroy');
        });
    });
});
