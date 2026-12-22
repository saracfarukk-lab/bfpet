<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| BF Pet proje yapilandirmasi
|--------------------------------------------------------------------------
|
| Projeye ozgu tum sabitler burada toplanir. Is kurallari kod icine
| gomulmez; servisler bu dosyayi okur.
|
*/

/*
|--------------------------------------------------------------------------
| MARKA BILGILERI (tek yer)
|--------------------------------------------------------------------------
|
| Firma adi, logo, iletisim ve sosyal medya bilgileri yalnizca burada
| tanimlanir. Degerler .env icindeki BFPET_* satirlariyla, telefon / e-posta /
| adres / WhatsApp ise ayrica panelde "Ayarlar > Site kimligi" ekranindan
| degistirilebilir. Bos birakilan alan sitede hic gosterilmez.
|
| Kaynak: bfpet.com.tr (Aralik 2026). Unvan: BF Ith. Ihr. ve Tic. Ltd. Sti.
|
*/
$marka = [
    'firma_adi' => env('BFPET_FIRMA_ADI', 'BF Pet'),
    'site_adresi' => env('BFPET_SITE_ADRESI', env('APP_URL', 'http://127.0.0.1:8000')),
    'telefon' => env('BFPET_TELEFON', '0212 871 69 52'),
    'mobil' => env('BFPET_MOBIL', '0530 974 69 52'),
    'eposta' => env('BFPET_EPOSTA', 'info@bfpet.com.tr'),
    'adres' => env('BFPET_ADRES', 'Atatürk Mah. Anafartalar Cad. No:29/B Büyükçekmece / İstanbul 34500'),
    // Ulke kodlu, yalnizca rakam (ornek: 905xxxxxxxxx). Bossa WhatsApp butonu gizlenir.
    'whatsapp' => env('BFPET_WHATSAPP', '905309746952'),
    // Logo dosyasi (public/ altinda yol veya tam URL).
    'logo_url' => env('BFPET_LOGO_URL', '/images/brand/bfpet-logo.png'),
    'logo_genislik' => (int) env('BFPET_LOGO_GENISLIK', 600),
    'logo_yukseklik' => (int) env('BFPET_LOGO_YUKSEKLIK', 228),
    'favicon_url' => env('BFPET_FAVICON_URL', '/images/brand/bfpet-favicon.png'),
    'sosyal' => [
        'facebook' => env('BFPET_FACEBOOK_URL', 'https://www.facebook.com/profile.php?id=61590348047612'),
        'x' => env('BFPET_X_URL', ''),
        'instagram' => env('BFPET_INSTAGRAM_URL', 'https://www.instagram.com/bfpet.com.tr/'),
        'linkedin' => env('BFPET_LINKEDIN_URL', 'https://www.linkedin.com/company/bfpet-grup'),
        // Iletisim sayfasinda ikonu yok; yalnizca SEO (Organization sameAs) icin.
        'youtube' => env('BFPET_YOUTUBE_URL', 'https://www.youtube.com/@bfpet-y7b'),
        'tiktok' => env('BFPET_TIKTOK_URL', 'https://www.tiktok.com/@bfpet5'),
    ],
    // Siparis bildirimlerinin gidecegi adres (bossa MAIL_FROM_ADDRESS).
    'siparis_eposta' => env('BFPET_SIPARIS_EPOSTA', env('MAIL_FROM_ADDRESS', '')),
];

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
        'canonical_host' => rtrim((string) $marka['site_adresi'], '/'),
        'organization_name' => $marka['firma_adi'],
        'organization_phone' => $marka['telefon'],
        'organization_mobile' => $marka['mobil'],
        'organization_email' => $marka['eposta'],
        'organization_address' => $marka['adres'],
        'same_as' => array_values(array_filter($marka['sosyal'])),
        'social' => $marka['sosyal'],
        'whatsapp_number' => $marka['whatsapp'],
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
            'sender_name' => env('DHL_SENDER_NAME', $marka['firma_adi']),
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
    | Saha sipariş ekranı (/saha). Sahada açılan cari, auto_approve açıkken
    | onaylı bayi olarak açılır; kapalıyken yönetici onayı bekler ve onaya
    | kadar sipariş alınamaz.
    */
    'field' => [
        'auto_approve' => (bool) env('SAHA_CARI_OTOMATIK_ONAY', true),
        'max_line_quantity' => 9999,
        // Kayıtlar UTC tutulur; saha ekranındaki saat ve "bugün" buna göre hesaplanır.
        'timezone' => 'Europe/Istanbul',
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
        // Eski Koşar Grup kimlikleri kaldirildi; BF Pet Google kimlikleri girilene kadar olcum yapilmaz.
        'gtag_id' => env('BFPET_GTAG_ID', ''),
        'ads_id' => env('BFPET_ADS_ID', ''),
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
            // Yalnızca saha sipariş ekranında sunulur; vitrinde seçilemez.
            'field_collection' => [
                'enabled' => true,
                'title' => 'Teslimatta / elden tahsilat',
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
            'admin' => $marka['siparis_eposta'],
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
        'audit_base_url' => env('PAGESPEED_AUDIT_BASE_URL') ?: $marka['site_adresi'],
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
        'hero_heading' => 'Bayilerimiz için 7/24 toptan sipariş',
        'hero_text' => 'Onaylı bayi hesabınızla fiyatları görün, siparişinizi kendiniz oluşturun.',
        'home' => [
            'usp' => '13:00’e kadar verilen stoktaki siparişler aynı gün kargoda.',
            // Yalnizca panel "Ayarlar" ekranindaki hero gorsel alani icin varsayilan.
            'hero_banner' => [
                'image' => '/images/home/banner-hero.jpg',
            ],
        ],
        'announcement' => env('KOSAR_ANNOUNCEMENT', 'Türkiye geneli ücretsiz kargo'),
        'announcement_url' => '/',
        'announcements' => [
            [
                'text' => 'Bayi hesabınızla 7/24 sipariş verebilirsiniz.',
                'button' => 'Bayi Girişi',
                'url' => '/hesabim/giris/',
            ],
            [
                'text' => '13:00’e kadar verilen stoktaki siparişler aynı gün kargoda.',
                'button' => null,
                'url' => null,
            ],
        ],
        'logo_text' => $marka['firma_adi'],
        'logo_url' => $marka['logo_url'],
        'logo_width' => $marka['logo_genislik'],
        'logo_height' => $marka['logo_yukseklik'],
        'favicon_url' => $marka['favicon_url'],
        'shop_url' => '/toptan/',
        'legal_pages' => [
            'mesafeli-satis-sozlesmesi' => 'Mesafeli Satış Sözleşmesi',
            'kvkk-aydinlatma-metni' => 'KVKK Aydınlatma Metni',
            'iptal-ve-iade' => 'İptal ve İade',
            'gizlilik-politikasi' => 'Gizlilik Politikası',
        ],
        'whatsapp_greeting' => 'Merhaba, '.$marka['firma_adi'].' ürünleri hakkında bilgi almak istiyorum.',
        'joinchat' => [
            'button_delay' => 3,
            'message_views' => 2,
            'bubble' => "Merhaba 👋\n\n".$marka['firma_adi']." bayi platformuna hoş geldiniz.\nÜrünlerimiz ve bayilik hakkında bilgi almak için bize WhatsApp üzerinden ulaşabilirsiniz.",
            'message_send' => $marka['firma_adi'].' bayi platformu üzerinden bilgi almak istiyorum.',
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
                'text' => 'Sipariş, ürün ve hesap sorularınız için ekibimizle yanınızdayız.',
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
                'title' => 'Bayiye Özel Fiyat',
                'text' => 'Onaylı bayi hesabınıza tanımlı iskonto ve özel fiyatlar otomatik uygulanır.',
                'icon' => '/wp-content/uploads/2025/11/tools-box.webp',
                'icon_fallback' => '/wp-content/uploads/2025/11/tools-box.png',
            ],
            [
                'title' => 'Cari Hesapla Sipariş',
                'text' => 'Tanımlı cari limitiniz dahilinde açık hesapla sipariş verebilirsiniz.',
                'icon' => '/wp-content/uploads/2025/11/guarantee.webp',
                'icon_fallback' => '/wp-content/uploads/2025/11/guarantee.png',
            ],
        ],
        'footer_about' => 'Kedi ve köpek ürünlerinde bayilere özel toptan satış platformu.',
        'copyright' => $marka['firma_adi'].'. Tüm hakları saklıdır.',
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
            'title' => 'BF Pet | Bayi Sipariş Platformu',
            'description' => 'Kedi ve köpek ürünlerinde bayilere özel toptan sipariş platformu. Onaylı bayi hesabınızla 7/24 sipariş verin.',
        ],

        'blog' => [
            'title' => 'Rehberler | BF Pet',
            'description' => 'Kedi ve köpek ürünleri seçimi ve kullanımı hakkında rehberler.',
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

        'legacy_redirects' => [
            [
                'source' => '/magaza/',
                'target' => '/toptan/',
                'notes' => 'Eski mağaza adresi → Toptan Alım',
            ],
        ],

        // Icerik HTML'inde birebir metin degisimi (eski => yeni). Bos: degisim yok.
        'content_rewrites' => [],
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
        'default_brand' => $marka['firma_adi'],
        'skip_page_slugs' => [
            'anasayfa', 'blog', 'sepet', 'odeme', 'hesabim', 'magaza',
            'favorilerim', 'karsilastirma',
        ],
        'skip_page_targets' => [
            'anasayfa' => '/',
            'blog' => '/blog/',
            'magaza' => '/toptan/',
            'sepet' => '/sepet/',
            'odeme' => '/odeme/',
            'hesabim' => '/hesabim/',
            'favorilerim' => '/hesabim/',
            'karsilastirma' => '/toptan/',
        ],
        'menu_locations' => [
            'header' => ['main-menu', 'menu-1'],
            'footer' => ['site-haritasi'],
            'footer_legal' => ['kurumsal'],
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
