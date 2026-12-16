<?php

declare(strict_types=1);

/*
 * BF Pet vitrin ayarları. Ana sayfa şerit başlıkları panelden
 * (Anasayfa düzenleyici) değiştirilebilir; RuntimeOverlay kayıtlı
 * değerleri buradaki varsayılanların üzerine yazar.
 */
return [
    'b2c' => [
        'brands' => [
            'lupox' => [
                'heading' => 'LUPOX Köpek Ürünleri',
                // Ürünlerin bağlı olduğu markanın slug'ı.
                'brand_slug' => env('BFPET_LUPOX_BRAND_SLUG', 'lupox'),
                // "Tümünü gör" bağlantısı; boşsa aynı slug'lı kategori aranır.
                'url' => env('BFPET_LUPOX_URL'),
                'category_slug' => 'lupox',
            ],
            'mynx' => [
                'heading' => 'MYNX Kedi Ürünleri',
                'brand_slug' => env('BFPET_MYNX_BRAND_SLUG', 'mynx'),
                'url' => env('BFPET_MYNX_URL'),
                'category_slug' => 'mynx',
            ],
        ],

        'listings' => [
            'arrivals' => ['title' => 'Yeni Gelenler', 'path' => '/yeni-gelenler/'],
            'bestsellers' => ['title' => 'Çok Satanlar', 'path' => '/cok-satanlar/'],
            'campaigns' => ['title' => 'Kampanyalar', 'path' => '/kampanyalar/'],
        ],

        // Ana sayfada gösterilecek kategori slug'ları (sıralı).
        // Boşsa en üst seviyedeki görünür kategoriler gösterilir.
        'featured_categories' => [],
    ],
];
