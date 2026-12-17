<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Koşar Grup proje yapilandirmasi
|--------------------------------------------------------------------------
|
| kosargrup.com gecisine ozgu tum sabitler burada toplanir. Is kurallari
| kod icine gomulmez; servisler bu dosyayi okur.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Izolasyon
    |--------------------------------------------------------------------------
    |
    | Kaynak projeler yalnizca salt okunur incelenir. Bu yollar import ve
    | dogrulama komutlarina verilir; uygulama bu yollara asla yazmaz.
    |
    */

    'isolation' => [
        'writable_root' => base_path(),

        'read_only_paths' => array_values(array_filter([
            env('KOSAR_SOURCE_GRUP_PATH'),
            env('KOSAR_SOURCE_TICARET_PATH'),
        ])),

        'read_only_connections' => [
            'legacy_grup',
            'legacy_ticaret',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Canli yazma sigortalari
    |--------------------------------------------------------------------------
    |
    | Hepsi varsayilan olarak kapali. Kapaliyken ilgili servis gercek HTTP
    | istegi atmaz; istegi loglar ve "dry run" sonucu dondurur. Acik onay
    | olmadan bu bayraklar acilmaz.
    |
    */

    'safety' => [
        'allow_live_writes' => env('KOSAR_ALLOW_LIVE_WRITES', false),

        'channels' => [
            'payment' => env('KOSAR_ALLOW_PAYMENT_LIVE', false),
            'marketplace' => env('KOSAR_ALLOW_MARKETPLACE_LIVE', false),
            'common_panel' => env('KOSAR_ALLOW_COMMON_PANEL_LIVE', false),
            'notifications' => env('KOSAR_ALLOW_NOTIFICATIONS_LIVE', false),
            'shipping' => env('KOSAR_ALLOW_SHIPPING_LIVE', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Site kimligi
    |--------------------------------------------------------------------------
    */

    'site' => [
        'canonical_host' => rtrim((string) env('KOSAR_CANONICAL_HOST', 'https://kosargrup.com'), '/'),
        'organization_name' => env('KOSAR_ORGANIZATION_NAME', 'Koşar Grup'),
        'organization_phone' => env('KOSAR_ORGANIZATION_PHONE', '0212 634 86 47'),
        'organization_mobile' => env('KOSAR_ORGANIZATION_MOBILE') ?: '0534 345 10 73',
        'organization_email' => env('KOSAR_ORGANIZATION_EMAIL', 'info@kosargrup.com'),
        'organization_address' => env('KOSAR_ORGANIZATION_ADDRESS', 'İnönü Mahallesi Hoca Ahmet Yesevi Caddesi 31/A Bağcılar/İstanbul'),
        'same_as' => array_values(array_filter(array_map('trim', explode(',', (string) env('KOSAR_SAME_AS', ''))))),
        'whatsapp_number' => env('KOSAR_WHATSAPP_NUMBER') ?: '905343451073',
        'currency' => 'TRY',
        'currency_symbol' => '₺',
    ],

    /*
    |--------------------------------------------------------------------------
    | URL kaliplari
    |--------------------------------------------------------------------------
    |
    | WooCommerce permalink yapisi birebir korunur. Sondaki "/" zorunludur.
    |
    */

    'urls' => [
        'product_base' => 'urun',
        'category_base' => 'urun-kategori',
        'tag_base' => 'urun-etiket',
        'cart' => 'sepet',
        'checkout' => 'odeme',
        'account' => 'hesabim',
        'blog_archive' => 'blog',
        'trailing_slash' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Eski medya
    |--------------------------------------------------------------------------
    |
    | Eski gorsel adresleri degismemeli: /wp-content/uploads/... yolu aynen
    | sunulur. Dosyalar public/wp-content/uploads altina kopyalanir.
    |
    */

    'legacy_media' => [
        'url_prefix' => '/wp-content/uploads',
        'public_path' => 'wp-content/uploads',
        'source_path' => env('KOSAR_LEGACY_UPLOADS_PATH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kargo
    |--------------------------------------------------------------------------
    |
    | Kaynak mu-plugin'de esik 0 idi: tum siparislerde ucretsiz kargo.
    | Schema metnindeki "5.000 TL" ifadesi ile bu ayar celisiyor; canli ayar
    | dogrulanana kadar schema metni bu degerlerden uretilir.
    |
    */

    'shipping' => [
        'free_shipping_enabled' => env('KOSAR_FREE_SHIPPING_ENABLED', true),
        'free_shipping_min_total' => (float) env('KOSAR_FREE_SHIPPING_MIN_TOTAL', 0),
        'free_shipping_label' => 'Ücretsiz Kargo',
        'free_shipping_country' => 'TR',
        'flat_rate_amount' => (float) env('KOSAR_SHIPPING_FLAT_RATE', 0),
        'flat_rate_label' => 'Standart kargo',
        'local_pickup_exempt' => true,
        'handling_days' => [
            'min' => (int) env('KOSAR_SHIPPING_HANDLING_MIN_DAYS', 0),
            'max' => (int) env('KOSAR_SHIPPING_HANDLING_MAX_DAYS', 1),
        ],
        'transit_days' => [
            'min' => (int) env('KOSAR_SHIPPING_TRANSIT_MIN_DAYS', 1),
            'max' => (int) env('KOSAR_SHIPPING_TRANSIT_MAX_DAYS', 3),
        ],
        'carriers' => [
            'manual' => 'Manuel',
            'dhl' => 'DHL eCommerce',
            'yurtici' => 'Yurtiçi Kargo',
            'mng' => 'MNG Kargo',
            'aras' => 'Aras Kargo',
            'ptt' => 'PTT Kargo',
            'surat' => 'Sürat Kargo',
            'other' => 'Diğer',
        ],
        'dhl' => [
            'enabled' => env('DHL_ENABLED', false),
            'sandbox' => env('DHL_SANDBOX', true),
            'base_url' => env('DHL_BASE_URL', 'https://api.dhlecommerce.asia'),
            'client_id' => env('DHL_CLIENT_ID', ''),
            'client_secret' => env('DHL_CLIENT_SECRET', ''),
            'customer_number' => env('DHL_CUSTOMER_NUMBER', ''),
            'account_number' => env('DHL_ACCOUNT_NUMBER', ''),
            'sender_name' => env('DHL_SENDER_NAME', env('APP_NAME', 'Koşar Grup')),
            'sender_phone' => env('DHL_SENDER_PHONE', ''),
            'sender_email' => env('DHL_SENDER_EMAIL', ''),
            'sender_address' => env('DHL_SENDER_ADDRESS', ''),
            'sender_city' => env('DHL_SENDER_CITY', ''),
            'sender_postal_code' => env('DHL_SENDER_POSTAL_CODE', ''),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Taksit
    |--------------------------------------------------------------------------
    |
    | Kaynak kural: 1500 TL alti taksit gosterilmez, 1501+ -> 3, 5001+ -> 6.
    |
    */

    'installments' => [
        'min_total' => (float) env('KOSAR_INSTALLMENT_MIN_TOTAL', 1500),
        'tiers' => [
            ['min' => 1501, 'count' => 3, 'rate' => 0],
            ['min' => 5001, 'count' => 6, 'rate' => 0.136],
            ['min' => 5001, 'count' => 9, 'rate' => 0.1925],
        ],
        /*
         * Canlı WooCommerce taksit widget'ındaki kart aileleri.
         * rate null ise varsayılan tier oranı kullanılır.
         */
        'banks' => [
            ['name' => 'Axess', 'rates' => [3 => 0, 6 => 0.141, 9 => 0.20]],
            ['name' => 'Bonus', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'CardFinans', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'Bankkart', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'Maximum', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'Paraf', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'World', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'Diğer Kartlar', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
            ['name' => 'Sağlam Kart', 'rates' => [3 => 0, 6 => 0.136, 9 => 0.1925]],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Kurumsal fatura
    |--------------------------------------------------------------------------
    |
    | Eski meta anahtarlari (_wc_other/kosargrup/...) import esleme icin.
    |
    */

    'corporate_invoice' => [
        'fields' => [
            'is_corporate' => 'kurumsal',
            'company_title' => 'firma-unvani',
            'tax_office' => 'vergi-dairesi',
            'tax_number' => 'vergi-no',
            'invoice_address' => 'fatura-adresi',
        ],
        'legacy_meta_prefix' => '_wc_other/kosargrup/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Bayi (B2B) modu
    |--------------------------------------------------------------------------
    |
    | Acikken: yeni kayitlar firma bilgisiyle "onay bekliyor" acilir, fiyat,
    | sepet ve odeme yalnizca yonetici onayli bayiye acilir. Kapaliyken eski
    | perakende davranisi gecerlidir.
    |
    */

    'dealer' => [
        'enabled' => (bool) env('B2B_DEALER_MODE', true),
        'group_slug' => 'bayi',
        'group_name' => 'Bayi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Toplu alim teklifi
    |--------------------------------------------------------------------------
    */

    'bulk_quote' => [
        'enabled' => true,
        'min_quantity' => 5,
        'reference_prefix' => 'TKL',
    ],

    /*
    |--------------------------------------------------------------------------
    | Iletisim formu
    |--------------------------------------------------------------------------
    |
    | /iletisim/ URL'si WP sayfa icerigiyle kalir; Elementor formu yerine
    | yerel kayit yapilir. E-posta gonderimi bildirim bayragi acilana
    | kadar yapilmaz.
    |
    */

    'contact' => [
        'enabled' => true,
        'page_slug' => 'iletisim',
        'subjects' => [
            'Genel bilgi',
            'Ürün danışmanlığı',
            'Bayilik / toptan',
            'Servis ve yedek parça',
            'Diğer',
        ],
        'product_subject' => 'Ürün danışmanlığı',
    ],

    /*
    |--------------------------------------------------------------------------
    | Olcum
    |--------------------------------------------------------------------------
    |
    | Canli Site Kit / Ads kimlikleri. Script ancak cerez onayi sonrasi
    | consent=granted olur. Test ortaminda kapali tutulur.
    |
    */

    'analytics' => [
        'enabled' => env('KOSAR_ANALYTICS_ENABLED', true),
        'gtag_id' => env('KOSAR_GTAG_ID', 'GT-NMDN6V9S'),
        'ads_id' => env('KOSAR_ADS_ID', 'AW-18107511707'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sepet ve odeme
    |--------------------------------------------------------------------------
    |
    | Siparis pending olusturulur, stok rezerve edilir; tahsilat odeme
    | sayfasinda PayTR / N Kolay (veya dry-run) ile tamamlanir.
    |
    */

    'checkout' => [
        'cart_cookie' => 'kosar_cart',
        'cart_cookie_minutes' => 60 * 24 * 30,
        'reservation_minutes' => 45,
        'guest_checkout' => true,
        'max_line_quantity' => 99,
        'vat_included' => true,
        'pending_payment_method' => 'pending',
        'pending_payment_title' => 'Ödeme bekleniyor',
    ],

    /*
    |--------------------------------------------------------------------------
    | AI (opsiyonel — anahtar yoksa kapalı)
    |--------------------------------------------------------------------------
    */

    'ai' => [
        'openai_api_key' => env('OPENAI_API_KEY', ''),
        'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Odeme saglayicilari
    |--------------------------------------------------------------------------
    |
    | Anahtarlar yalnizca .env / sifreli ayarlardadir. Canli HTTP, KOSAR_ALLOW
    | bayraklari acilmadan atilmaz; kapaliyken sahte token ve was_dry_run kaydi
    | uretilir.
    |
    */

    'payments' => [
        'methods' => [
            'paytr' => [
                'enabled' => env('KOSAR_PAYTR_ENABLED', true),
                'title' => 'Kredi / Banka Kartı (PayTR)',
            ],
            'paytr_eft' => [
                'enabled' => env('KOSAR_PAYTR_EFT_ENABLED', true),
                'title' => 'Havale / EFT (PayTR)',
            ],
            'nkolay' => [
                'enabled' => env('NKOLAY_ENABLED', false),
                'title' => env('NKOLAY_TITLE', 'Kredi kartı'),
            ],
            'on_account' => [
                'enabled' => env('KOSAR_ON_ACCOUNT_ENABLED', true),
                'title' => 'Cari hesaba yaz',
            ],
        ],

        'paytr' => [
            'merchant_id' => env('PAYTR_MERCHANT_ID', ''),
            'merchant_key' => env('PAYTR_MERCHANT_KEY', ''),
            'merchant_salt' => env('PAYTR_MERCHANT_SALT', ''),
            'test_mode' => env('PAYTR_TEST_MODE', true),
            'get_token_url' => 'https://www.paytr.com/odeme/api/get-token',
            'iframe_base' => 'https://www.paytr.com/odeme/guvenli/',
            'oid_separator' => 'KOSAR',
            'timeout_limit' => 30,
            'currency' => 'TL',
        ],

        'nkolay' => [
            'sx' => env('NKOLAY_SX', ''),
            'client_code' => env('NKOLAY_CLIENT_CODE', ''),
            'client_username' => env('NKOLAY_CLIENT_USERNAME', ''),
            'client_password' => env('NKOLAY_CLIENT_PASSWORD', ''),
            'secret' => env('NKOLAY_SECRET', ''),
            'test_mode' => env('NKOLAY_TEST_MODE', true),
            'api_base' => env('NKOLAY_API_BASE', 'https://payment.nkolayislem.com.tr'),
            'test_vpos_url' => env('NKOLAY_TEST_VPOS_URL', 'https://paynkolaytest.nkolayislem.com.tr/Vpos'),
            'live_vpos_url' => env('NKOLAY_LIVE_VPOS_URL', 'https://paynkolay.nkolayislem.com.tr/Vpos'),
            'oid_separator' => 'NKOLAY',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bildirimler
    |--------------------------------------------------------------------------
    |
    | Telegram yalnizca processing / on_hold / completed icin gider.
    | Canli gonderim KOSAR_ALLOW_NOTIFICATIONS_LIVE + ana sigorta ister.
    |
    */

    'notifications' => [
        'mail' => [
            'admin' => env('KOSAR_ORDER_NOTIFY_EMAIL', env('MAIL_FROM_ADDRESS', 'siparis@kosargrup.com')),
        ],
        'telegram' => [
            'enabled' => env('KOSAR_TELEGRAM_ENABLED', false),
            'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
            'chat_id' => env('TELEGRAM_CHAT_ID', ''),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | PageSpeed Insights
    |--------------------------------------------------------------------------
    */

    'pagespeed' => [
        'api_key' => env('PAGESPEED_API_KEY', ''),
        'audit_base_url' => env('PAGESPEED_AUDIT_BASE_URL', env('APP_URL', 'https://kosargrup.com')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ortak Panel (panel.kosarvantilator.com)
    |--------------------------------------------------------------------------
    |
    | Kaynak MU-plugin ile ayni sozlesme: POST /api/receive.php JSON.
    | Canli HTTP KOSAR_ALLOW_COMMON_PANEL_LIVE + ana sigorta ister.
    |
    */

    'common_panel' => [
        'enabled' => env('KOSAR_COMMON_PANEL_ENABLED', true),
        'endpoint' => env('COMMON_PANEL_ENDPOINT', 'https://panel.kosarvantilator.com/api/receive.php'),
        'api_key' => env('COMMON_PANEL_API_KEY', ''),
        'site_origin' => env('COMMON_PANEL_SITE_ORIGIN', 'kosargrup'),
        'source' => env('COMMON_PANEL_SOURCE', 'laravel'),
        'timeout' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pazaryerleri
    |--------------------------------------------------------------------------
    |
    | Tek servis katmani. Canli HTTP KOSAR_ALLOW_MARKETPLACE_LIVE ister.
    | Akakce yalnizca token korumali XML feed ile beslenir.
    |
    */

    'marketplaces' => [
        'round_to_nine' => [
            'trendyol' => true,
            'hepsiburada' => false,
            'pazarama' => false,
            'n11' => false,
            'akakce' => false,
        ],
        'akakce_feed_token' => env('AKAKCE_FEED_TOKEN', ''),
        'akakce_feed_limit' => 3000,
        'max_retries' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Vitrin
    |--------------------------------------------------------------------------
    |
    | Fynode gorunumu Blade ile yeniden uretilir. Bu metinler import oncesi
    | varsayilanlardir; panel ayarlari Asama 5'ten sonra onlerine gecer.
    |
    */

    'storefront' => [
        'hero_heading' => 'Teknoloji İle Konforu Buluşturuyoruz !',
        'hero_text' => 'Vantilatör projeleriniz için ücretsiz danışmanlık alın.',
        'home' => [
            'usp' => '13:00’e kadar verilen stoktaki siparişler aynı gün kargoda.',
            'consult' => 'Fabrikanız için doğru vantilatör seçimini birlikte yapalım.',
            'hero_banner' => [
                'image' => '/wp-content/uploads/2026/05/slider.webp',
                'image_mobile' => '/wp-content/uploads/2026/05/slider-mobil.webp',
                'alt' => 'slider',
                'alt_mobile' => 'slider mobil',
                'url' => '/urun/kosar-ksv-750-sanayi-tipi-vantilator-30-ayakli/',
                'button' => 'Hemen İncele',
                'width' => 1440,
                'height' => 740,
                'width_mobile' => 1254,
                'height_mobile' => 1254,
            ],
            'promo_banners' => [
                [
                    'image' => '/wp-content/uploads/2026/05/kosar-aeromini12.webp',
                    'alt' => 'koşar aeromini12',
                    'title' => '',
                    'url' => '/urun/kosar-aeromini-12-ev-tipi-vantilator-sarhos-model-9-hiz-kumandali/',
                    'label' => 'Detayları Gör',
                ],
                [
                    'image' => '/wp-content/uploads/2026/05/ksv-dk500-sanayi-tipi-vantilator.webp',
                    'alt' => 'ksv-dk500 sanayi tipi vantilatör',
                    'title' => '',
                    'url' => '/urun/kosar-ksv-dk500-uzaktan-kumandali-sanayi-tipi-vantilator/',
                    'label' => 'Detayları Gör',
                ],
            ],
            'story_heading' => 'Ayaklı Vantilatörler',
            'story_title' => 'Modern Tasarım. Güçlü Serinlik.',
            'story_text' => 'Aero Mini 12, güçlü hava akışı ve ultra sessiz çalışma teknolojisini modern tasarım anlayışıyla bir araya getirir.',
            'story_image' => '/wp-content/uploads/2026/05/aeromini-12-kosar-vantilator-1-1024x576.webp',
            'story_image_alt' => 'Koşar Aero Mini 12 ev tipi vantilatör',
            'wide_banner' => [
                'image' => '/wp-content/uploads/2026/05/slider222-1-1.webp',
                'image_mobile' => '/wp-content/uploads/2026/05/slider222-mobil.webp',
                'alt' => 'Sanayi tipi vantilatör ayaklı seri',
                'kicker' => 'Sanayi Tipi Vantilatör',
                'title' => 'Ayaklı Seri',
                'button' => 'İncele',
                'url' => '/urun-kategori/vantilator/ayakli-vantilator/',
                'url_mobile' => '/urun-kategori/vantilator/ev-tipi-vantilatorler/',
            ],
            'ev_heading' => 'Ev Tipi Vantilatörler',
            'ev_intro_title' => 'Modern Tasarım. Güçlü Serinlik.',
            'ev_intro_text' => 'Aero Mini 12, güçlü hava akışı ve ultra sessiz çalışma teknolojisini modern tasarım anlayışıyla bir araya getirir.',
            'ev_category' => 'ev-tipi-vantilatorler',
            'sanayi_kicker' => 'Sanayi Tipi Vantilatör',
            'sanayi_heading' => 'Ayaklı Seri',
            'sanayi_category' => 'sanayi-tipi-vantilator',
            'sale_heading' => 'İndirimdekiler',
            'sale_text' => 'Kampanyalı vantilatör modelleri, stoklarla sınırlıdır.',
            'remote_heading' => 'Kumandalı Duvar Tipi Vantilatör',
            'remote_text' => 'Yeni ürünümüz, duvar tipi kumandalı fanlarımız, evlerde, ofislerde ve diğer kapalı alanlarda kullanılan havalandırma sistemlerinin öncüsüdür.',
            'remote_category' => 'duvar-tipi-kumandali-vantilator',
            'picked_legacy_ids' => [2507, 2552, 2558, 2809],
            'spots' => [
                [
                    'slug' => 'duvar-tipi-kumandali-vantilator',
                    'title' => 'Kumandalı Duvar Tipi Vantilatör',
                    'text' => 'Yeni ürünümüz, duvar tipi kumandalı fanlarımız, evlerde, ofislerde ve diğer kapalı alanlarda kullanılan havalandırma sistemlerinin öncüsüdür.',
                    'image' => '/wp-content/uploads/2026/05/kosar-ksv-dk750-sanayi-tipi-vantilator.webp',
                ],
                [
                    'slug' => 'ayakli-vantilator',
                    'title' => 'Ayaklı Vantilatör',
                    'text' => 'Firmamız, havalandırma ihtiyaçlarınızı karşılamak için ürettiğimiz ayak tipi model fanlar ile işletmenizin konforunu artırıyoruz.',
                    'image' => '/wp-content/uploads/2026/05/kosar-ksv-750-sanayi-tipi-vantilator.webp',
                ],
                [
                    'slug' => 'duvar-tipi-vantilator',
                    'title' => 'Duvar Tipi Vantilatör',
                    'text' => 'Duvar tipi fanlarımız, evlerde, ofislerde ve diğer kapalı alanlarda kullanılan havalandırma sistemlerinin öncüsüdür.',
                    'image' => '/wp-content/uploads/2026/05/kosar-ksv-d750-sanayi-tipi-vantilator.webp',
                ],
            ],
            'testimonials_heading' => 'Müşterilerimiz Ne Diyor?',
            'testimonials_intro' => 'KOŞAR sanayi tipi vantilatörleriyle üretim alanlarını daha serin, güvenli ve verimli hale getiren işletmelerin deneyimlerinden bazıları.',
            'testimonials' => [
                [
                    'quote' => 'Atölyemizde yaz aylarında çalışmak neredeyse imkânsızdı. KOŞAR sanayi tipi vantilatörleri kurulduktan sonra hem ortam ısısı düştü hem de çalışanların konforu gözle görülür şekilde arttı. Gürültü seviyesi beklediğimizden çok daha düşük.',
                    'author' => 'Ahmet Yılmaz – İşletme Müdürü',
                ],
            ],
            'stats' => [
                [
                    'value' => '1.5k',
                    'label' => 'Mutlu İş Ortağı',
                    'text' => 'Türkiye genelinde fabrika, atölye, depo ve mağaza gibi farklı sektörlerde KOŞAR sanayi tipi vantilatör çözümlerini tercih eden 1.500’den fazla iş ortağı.',
                ],
                [
                    'value' => '300k',
                    'label' => 'İyileştirilen Çalışma Alanı',
                    'text' => 'Endüstriyel vantilatör projelerimizle hava sirkülasyonunu iyileştirdiğimiz toplam kapalı alan büyüklüğü. Çalışan konforu ve verimlilik için doğru hava akışı sağlıyoruz.',
                ],
            ],
        ],
        'announcement' => env('KOSAR_ANNOUNCEMENT', 'Türkiye geneli ücretsiz kargo'),
        'announcement_url' => '/',
        'announcements' => [
            [
                'text' => 'Vantilatör projeleriniz için ücretsiz danışmanlık alın.',
                'button' => 'Uzmanla Görüşün',
                'url' => '/iletisim/',
            ],
            [
                'text' => '13:00’e kadar verilen stoktaki siparişler aynı gün kargoda.',
                'button' => null,
                'url' => null,
            ],
            [
                'text' => 'Fabrikanız için doğru vantilatör seçimini birlikte yapalım.',
                'button' => 'Teklif Alın',
                'url' => '/teklif/',
            ],
        ],
        'logo_text' => env('KOSAR_LOGO_TEXT', 'Koşar Grup'),
        'logo_url' => env('KOSAR_LOGO_URL', '/wp-content/uploads/2025/11/kosargrup-logo-1728543793-1.svg'),
        'logo_width' => (int) env('KOSAR_LOGO_WIDTH', 2271),
        'logo_height' => (int) env('KOSAR_LOGO_HEIGHT', 528),
        'favicon_url' => env('KOSAR_FAVICON_URL', '/wp-content/uploads/2025/11/kosargrup-logo-1728543793-1.svg'),
        'shop_url' => '/urun-kategori/vantilator/',
        'legal_pages' => [
            'mesafeli-satis-sozlesmesi' => 'Mesafeli Satış Sözleşmesi',
            'kvkk-aydinlatma-metni' => 'KVKK Aydınlatma Metni',
            'iptal-ve-iade' => 'İptal ve İade',
            'gizlilik-politikasi' => 'Gizlilik Politikası',
        ],
        'whatsapp_greeting' => 'Merhaba, Koşar Grup ürünleri hakkında bilgi almak istiyorum.',
        'joinchat' => [
            'button_delay' => 3,
            'message_views' => 2,
            'bubble' => "Merhaba 👋\n\nKoşar Grup'a hoş geldiniz.\nÜrünlerimiz ve hizmetlerimiz hakkında bilgi almak için bize WhatsApp üzerinden ulaşabilirsiniz.",
            'message_send' => 'Koşar Grup web sitesi üzerinden bilgi almak istiyorum.',
            'cta' => 'Sohbete Başla',
        ],
        'payment_icons' => [
            '/wp-content/mu-plugins/assets/payment-icons/visa.svg',
            '/wp-content/mu-plugins/assets/payment-icons/mastercard.svg',
            '/wp-content/mu-plugins/assets/payment-icons/troy.svg',
        ],
        'search_placeholder' => 'Ürün, SKU veya kategori ara',
        'products_per_page' => 8,
        'posts_per_page' => 10,
        'trust' => [
            [
                'title' => 'Müşteri ve Teknik Destek',
                'text' => 'Sanayi tipi vantilatör seçimi, projelendirme ve arıza tespiti için uzman ekibimizle yanınızdayız.',
                'icon' => '/wp-content/uploads/2025/11/chat.webp',
                'icon_fallback' => '/wp-content/uploads/2025/11/chat.png',
            ],
            [
                'title' => 'Hızlı Stoktan Teslim',
                'text' => 'Stokta bulunan ürünler için aynı gün sevkiyat, Türkiye geneline hızlı teslimat imkânı.',
                'icon' => '/wp-content/uploads/2025/11/fast-delivery.webp',
                'icon_fallback' => '/wp-content/uploads/2025/11/fast-delivery.png',
            ],
            [
                'title' => 'Yetkili Servis & Yedek Parça',
                'text' => 'KOŞAR vantilatörler için garanti içi ve dışı servis, orijinal yedek parça desteği.',
                'icon' => '/wp-content/uploads/2025/11/tools-box.webp',
                'icon_fallback' => '/wp-content/uploads/2025/11/tools-box.png',
            ],
            [
                'title' => 'Endüstriyel Proje Danışmanlığı',
                'text' => 'Fabrika, atölye ve depolarınız için hava sirkülasyonu hesabı.',
                'icon' => '/wp-content/uploads/2025/11/guarantee.webp',
                'icon_fallback' => '/wp-content/uploads/2025/11/guarantee.png',
            ],
        ],
        'footer_about' => 'Sanayi tipi vantilatör, aspiratör ve havalandırma çözümleri.',
        'copyright' => 'Koşar Grup. Tüm hakları saklıdır.',
    ],

    /*
    |--------------------------------------------------------------------------
    | SEO
    |--------------------------------------------------------------------------
    |
    | Rank Math + tema + MU-plugin kurallari tek kaynaga indirilir.
    | Canonical her zaman canonical_host uzerinden uretilir.
    |
    */

    'seo' => [
        'title_separator' => ' | ',
        'default_og_type' => 'website',
        'twitter_card' => 'summary_large_image',
        // @handle; boşsa twitter:site basılmaz
        'twitter_site' => trim((string) env('KOSAR_TWITTER_SITE', '')),
        'locale' => 'tr_TR',
        'default_og_image' => '/wp-content/uploads/2026/05/slider.webp',
        'default_og_image_width' => (int) env('KOSAR_DEFAULT_OG_IMAGE_WIDTH', 1200),
        'default_og_image_height' => (int) env('KOSAR_DEFAULT_OG_IMAGE_HEIGHT', 630),
        'index_robots' => 'index, follow, max-snippet:-1, max-video-preview:-1, max-image-preview:large',
        // Staging / pre-cutover: true → robots.txt Disallow:/ + tüm sayfalar noindex
        'force_noindex' => filter_var(env('KOSAR_FORCE_NOINDEX', false), FILTER_VALIDATE_BOOLEAN),
        // Google Search Console HTML meta doğrulama (içerik token’ı; boşsa meta basılmaz)
        'google_site_verification' => trim((string) env('GOOGLE_SITE_VERIFICATION', '')),
        // Offer.priceValidUntil (gün). Google Merchant / rich result uyumu.
        'offer_price_valid_days' => (int) env('KOSAR_OFFER_PRICE_VALID_DAYS', 365),

        'home' => [
            'title' => 'Koşar Grup | Sanayi ve Ev Tipi Vantilatör Üretici Firma',
            'description' => 'Koşar Grup resmi web sitesi. Sanayi tipi, ev tipi, ayaklı ve duvar tipi vantilatör modelleri, güncel fiyatlar ve 2 yıl garanti ile Türkiye geneline hızlı teslimat.',
        ],

        'blog' => [
            'title' => 'Vantilatör Rehberleri ve Havalandırma Bilgileri | Koşar Grup',
            'description' => 'Vantilatör seçimi, kullanım, bakım ve endüstriyel havalandırma hakkında uzman rehberleri.',
        ],

        'merchant_return' => [
            'enabled' => env('KOSAR_MERCHANT_RETURN_SCHEMA_ENABLED', true),
            'country' => 'TR',
            'days' => (int) env('KOSAR_MERCHANT_RETURN_DAYS', 14),
            'method' => 'ReturnByMail',
            'fees' => 'ReturnFeesCustomerResponsibility',
        ],

        'noindex_paths' => [
            '/sepet/',
            '/odeme/',
            '/hesabim/',
            '/ara/',
            '/teklif/',
            '/feeds/',
        ],

        'noindex_query_keys' => ['page', 'sort', 'q', 's', 'orderby', 'min_price', 'max_price', 'filter', 'per_page'],

        /*
         | Faceted ?filter= / ?sort= etc. are meta noindex,follow + clean canonical (SeoRenderer).
         | Do NOT Disallow those query URLs in robots.txt: Google must fetch the page to see
         | noindex/canonical. Legacy WC /*?filter_ stays for old crawl patterns only.
         */
        'robots_disallow' => [
            '/yonetim',
            '/sepet/',
            '/odeme/',
            '/hesabim/',
            '/ara/',
            '/teklif/',
            '/feeds/',
            '/wp-content/uploads/wc-logs/',
            '/wp-content/uploads/woocommerce_transient_files/',
            '/wp-content/uploads/woocommerce_uploads/',
            '/*?add-to-cart=',
            '/*?orderby=',
            '/*?filter_',
            '/*?shop_view=',
            '/*?remove_item=',
            '/*?removed_item=',
            '/?s=',
            '/*?replytocom=',
            '/*preview=true',
        ],

        'pillar' => [
            'vantilator_category' => '/urun-kategori/vantilator/',
            'sanayi_category' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
            'page_slugs' => [
                'vantilator' => '/urun-kategori/vantilator/',
            ],
            'post_slugs' => [
                'vantilator-nedir-cesitleri-secim-rehberi' => '/urun-kategori/vantilator/',
                'vantilator-cesitleri-karsilastirma-rehberi-2026' => '/urun-kategori/vantilator/',
                'vantilator-modelleri-nasil-secilir-rehberi-2026' => '/urun-kategori/vantilator/',
                'kosar-vantilator-modelleri-rehberi-2026' => '/urun-kategori/vantilator/',
                'en-iyi-sanayi-tipi-vantilator' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
                'sanayi-tipi-vantilator-secim-rehberi' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
                'sanayi-tipi-vantilator-fiyatlari-modelleri' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
                'sanayi-tipi-vantilator-modelleri-rehberi-2026' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
                'endustriyel-vantilator-rehberi-2026' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
                'sanayi-fan-rehberi' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
            ],
        ],

        'yazin_evergreen' => [
            'yazin-duvar-tipi-vantilator-modelleri-rehberi-2026' => 'duvar-tipi-vantilator-modelleri-rehberi-2026',
            'yazin-sanayi-tipi-vantilator-modelleri-rehberi-2026' => 'term:sanayi-tipi-vantilator',
            'yazin-ayakli-vantilator-modelleri-rehberi-2026' => 'term:sanayi-tipi-vantilator',
            'yazin-sessiz-vantilator-modelleri-rehberi-2026' => 'sessiz-vantilator-rehberi-2026',
            'yazin-hangi-vantilator-alinir-rehberi-2026' => 'term:vantilator',
            'yazin-uzaktan-kumandali-vantilator-rehberi-2026' => 'ksv-d-dk-serisi-farklari-rehberi-2026',
            'yazin-fabrika-depo-serinletme-vantilator-rehberi-2026' => 'term:sanayi-tipi-vantilator',
            'yazin-apartman-site-vantilator-rehberi-2026' => 'apartman-site-ortak-alan-vantilator-rehberi-2026',
            'yazin-avm-magaza-vantilator-rehberi-2026' => 'magaza-showroom-vantilator-rehberi-2026',
            'yazin-hastane-klinik-vantilator-rehberi-2026' => 'hastane-bekleme-poliklinik-vantilator-rehberi-2026',
            'yazin-kuafor-berber-vantilator-rehberi-2026' => 'kuafor-berber-salonu-vantilator-rehberi-2026',
            'yazin-kafe-restoran-vantilator-rehberi-2026' => 'kafe-restoran-duvar-tipi-vantilator-rehberi-2026',
            'yazin-pastane-firin-vantilator-rehberi-2026' => 'pastane-firin-arka-alan-vantilator-rehberi-2026',
            'yazin-salon-ev-tipi-vantilator-rehberi-2026' => 'page:ev-tipi-vantilator',
            'yazin-toptan-vantilator-siparis-rehberi-2026' => 'toptan-vantilator-alim-rehberi-2026',
        ],

        'legacy_redirects' => [
            [
                'source' => '/magaza/',
                'target' => '/urun-kategori/vantilator/',
                'notes' => 'WooCommerce magaza → vantilatör kategorisi',
            ],
            [
                'source' => '/urun/kosar-ksv-d500-sanayi-tipi-vantilator-20-inc-duvar-tipi/',
                'target' => '/urun/kosar-ksv-dk500-uzaktan-kumandali-sanayi-tipi-vantilator/',
                'notes' => 'Kırık D500 → DK500',
            ],
            [
                'source' => '/urun/kosar-ksv-d750-sanayi-tipi-vantilator-30-inc-duvar-tipi/',
                'target' => '/urun/kosar-ksv-d750-sanayi-tipi-vantilator-30-duvar-tipi/',
                'notes' => 'Yanlış D750 slug',
            ],
            [
                'source' => '/sanayi-tipi-vantilator/',
                'target' => '/urun-kategori/vantilator/sanayi-tipi-vantilator/',
                'notes' => 'Sanayi hub → kategori pillar',
            ],
        ],

        'content_rewrites' => [
            'kosar-ksv-d500-sanayi-tipi-vantilator-20-inc-duvar-tipi' => 'kosar-ksv-dk500-uzaktan-kumandali-sanayi-tipi-vantilator',
            'kosar-ksv-d750-sanayi-tipi-vantilator-30-inc-duvar-tipi' => 'kosar-ksv-d750-sanayi-tipi-vantilator-30-duvar-tipi',
            'KSV-D500' => 'KSV-DK500',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | WordPress import
    |--------------------------------------------------------------------------
    |
    | Kaynak yalnizca okunur. Import Laravel veritabanina yazar; WP'ye dokunmaz.
    |
    */

    'import' => [
        'connection' => 'legacy_grup',
        'default_brand' => 'Koşar',
        'skip_page_slugs' => [
            'anasayfa', 'blog', 'sepet', 'odeme', 'hesabim', 'magaza',
            'favorilerim', 'karsilastirma',
        ],
        'skip_page_targets' => [
            'anasayfa' => '/',
            'blog' => '/blog/',
            'magaza' => '/urun-kategori/vantilator/',
            'sepet' => '/sepet/',
            'odeme' => '/odeme/',
            'hesabim' => '/hesabim/',
            'favorilerim' => '/hesabim/',
            'karsilastirma' => '/urun-kategori/vantilator/',
        ],
        'menu_locations' => [
            'header' => ['main-menu', 'menu-1'],
            'footer' => ['site-haritasi'],
            'footer_legal' => ['kurumsal'],
        ],
        'category_headings' => [
            'vantilator' => 'Vantilatör Fiyatları ve Modelleri',
            'sanayi-tipi-vantilator' => 'Sanayi Tipi Vantilatör',
        ],
        'customer_roles' => ['customer'],
        'rewrite_hosts' => [
            'https://kosargrup.com',
            'http://kosargrup.com',
            'http://localhost:8080',
            'https://localhost:8080',
        ],
    ],

];
