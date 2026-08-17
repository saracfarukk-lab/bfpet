<?php

declare(strict_types=1);

namespace Tests\Feature\Import;

use App\Auth\WordPressPasswordHasher;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Media;
use App\Models\Order;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use App\Models\Redirect;
use App\Services\Import\WordPress\WordPressDump;
use App\Services\Import\WordPress\WordPressImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WordPressImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_does_not_persist_records(): void
    {
        $dump = $this->dump();

        $report = app(WordPressImporter::class)->import($dump, dryRun: true);

        $this->assertTrue($report->dryRun);
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, Page::query()->count());
        $this->assertSame(0, Customer::query()->count());
        $this->assertGreaterThan(0, $report->created['products'] ?? 0);
    }

    public function test_catalog_content_and_orders_are_imported_idempotently(): void
    {
        $dump = $this->dump();
        $importer = app(WordPressImporter::class);

        $importer->import($dump);
        $importer->import($dump);

        $this->assertSame(2, Product::query()->count());
        $product = Product::query()->where('sku', 'KSV500')->with(['media', 'seoMeta', 'categories'])->first();
        $this->assertSame('KSV500', $product?->sku);
        $this->assertSame('kosar-ksv-500', $product?->slug);
        $this->assertSame(ProductStatus::Published, $product?->status);
        $this->assertSame(5199.0, (float) $product?->sale_price);
        $this->assertTrue($product?->categories->contains('slug', 'vantilator'));
        $this->assertSame('/wp-content/uploads/2025/12/ksv-500.png', $product?->featuredImage()?->url());
        $this->assertSame('Koşar KSV-500 | 140W', $product?->seo()->title);

        $variable = Product::query()->where('sku', 'KSV-VAR')->with(['variations', 'productAttributes'])->first();
        $this->assertSame(ProductType::Variable, $variable?->type);
        $this->assertTrue($variable?->isPurchasable());
        $this->assertSame(2, $variable?->variations->count());
        $this->assertSame(2, ProductVariation::query()->count());
        $this->assertTrue($variable?->productAttributes->contains('is_variation', true));
        $this->assertSame('Beyaz', $variable?->variations->firstWhere('sku', 'KSV-VAR-B')?->attribute_values['pa_renk'] ?? null);

        $this->post(route('cart.add'), [
            'product_id' => $variable?->id,
            'variation_id' => $variable?->variations->firstWhere('sku', 'KSV-VAR-B')?->id,
            'quantity' => 1,
        ])->assertRedirect('/sepet/');

        $this->assertNull(Page::query()->where('legacy_wp_id', 32)->value('published_at'));
        $this->assertSame('bayi-olmak-istiyorum-32', Page::query()->where('legacy_wp_id', 32)->value('slug'));

        $this->assertSame(1, Page::query()->where('slug', 'hakkimizda')->count());
        $this->assertSame(0, Page::query()->where('slug', 'sepet')->count());
        $this->assertSame(0, Page::query()->where('slug', 'anasayfa')->count());
        $this->assertSame(1, Post::query()->where('slug', 'vantilator-secim-rehberi')->count());

        $this->assertTrue(Redirect::query()->where('source_path', '/urun/eski-ksv-500/')->exists());
        $this->assertTrue(Redirect::query()->where('source_path', '/bilgi/')->where('source', 'rank-math')->exists());
        $this->assertTrue(
            Redirect::query()
                ->where('source_path', '/anasayfa/')
                ->where('target_path', '/')
                ->where('source', 'wordpress-skip-page')
                ->exists()
        );
        $this->assertFalse(Redirect::query()->where('source_path', '/sepet/')->exists());
        $this->assertFalse(Redirect::query()->where('source_path', '/blog/')->exists());

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(OrderStatus::Processing, Order::query()->first()?->status);
        $this->assertSame('3148', Order::query()->first()?->number);
        $this->assertSame('import', Order::query()->first()?->created_via);

        $this->get('/')
            ->assertOk()
            ->assertSee('Koşar Grup | Sanayi ve Ev Tipi Vantilatör Üretici Firma', false)
            ->assertSee('Teknoloji İle Konforu Buluşturuyoruz !', false);

        $this->get('/anasayfa/')->assertRedirect('/');
    }

    public function test_legacy_wordpress_password_is_accepted_and_upgraded(): void
    {
        $hasher = app(WordPressPasswordHasher::class);
        $hash = $hasher->wrapBcrypt('eski-parola-2026');
        $dump = $this->dump($hash);

        app(WordPressImporter::class)->import($dump);

        $this->post(route('account.login.store'), [
            'email' => 'musteri@example.com',
            'password' => 'eski-parola-2026',
        ])->assertRedirect('/hesabim/');

        $customer = Customer::query()->where('email', 'musteri@example.com')->first();
        $this->assertNotNull($customer?->password);
        $this->assertNull($customer?->legacy_password_hash);
        $this->assertFalse((bool) $customer?->password_needs_rehash);
        $this->assertTrue(str_starts_with((string) $customer?->password, '$2y$'));
    }

    public function test_duplicate_wordpress_attachment_paths_share_one_media_row(): void
    {
        $dump = $this->dump();
        $dump->posts[11] = [
            'ID' => 11,
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_title' => 'KSV-500 kopya',
            'post_name' => 'ksv-500-kopya',
            'post_content' => '',
            'post_excerpt' => '',
            'post_parent' => 0,
            'menu_order' => 0,
            'post_mime_type' => 'image/png',
            'guid' => 'https://kosargrup.com/wp-content/uploads/2025/12/ksv-500.png',
            'post_date_gmt' => '2025-12-01 00:00:00',
        ];
        $dump->postMeta[11] = ['_wp_attached_file' => '2025/12/ksv-500.png'];

        app(WordPressImporter::class)->import($dump, only: ['catalog']);

        $this->assertSame(1, Media::query()->where('legacy_path', '2025/12/ksv-500.png')->count());
    }

    public function test_artisan_command_dry_run_loads_a_dump_without_persisting(): void
    {
        $this->mock(\App\Services\Import\WordPress\DatabaseWordPressLoader::class)
            ->shouldReceive('load')
            ->once()
            ->andReturn($this->dump());

        $this->artisan('kosar:import-wordpress', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Product::query()->count());
    }

    /**
     * @param  string|null  $passwordHash
     */
    private function dump(?string $passwordHash = null): WordPressDump
    {
        $passwordHash ??= app(WordPressPasswordHasher::class)->wrapBcrypt('eski-parola-2026');

        return new WordPressDump(
            posts: [
                10 => [
                    'ID' => 10,
                    'post_type' => 'attachment',
                    'post_status' => 'inherit',
                    'post_title' => 'KSV-500',
                    'post_name' => 'ksv-500',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => 'image/png',
                    'guid' => 'https://kosargrup.com/wp-content/uploads/2025/12/ksv-500.png',
                    'post_date_gmt' => '2025-12-01 00:00:00',
                ],
                20 => [
                    'ID' => 20,
                    'post_type' => 'product',
                    'post_status' => 'publish',
                    'post_title' => 'Koşar KSV-500',
                    'post_name' => 'kosar-ksv-500',
                    'post_content' => '<p>140 Watt. <a href="https://kosargrup.com/urun/kosar-ksv-500/">ürün</a></p>',
                    'post_excerpt' => 'Sanayi tipi',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-12-02 00:00:00',
                ],
                21 => [
                    'ID' => 21,
                    'post_type' => 'product',
                    'post_status' => 'publish',
                    'post_title' => 'Koşar KSV Varyasyon',
                    'post_name' => 'kosar-ksv-varyasyon',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 1,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-12-03 00:00:00',
                ],
                22 => [
                    'ID' => 22,
                    'post_type' => 'product_variation',
                    'post_status' => 'publish',
                    'post_title' => 'Koşar KSV Varyasyon - Beyaz',
                    'post_name' => 'kosar-ksv-varyasyon-beyaz',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 21,
                    'menu_order' => 1,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-12-03 00:00:00',
                ],
                23 => [
                    'ID' => 23,
                    'post_type' => 'product_variation',
                    'post_status' => 'publish',
                    'post_title' => 'Koşar KSV Varyasyon - Siyah',
                    'post_name' => 'kosar-ksv-varyasyon-siyah',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 21,
                    'menu_order' => 2,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-12-03 00:00:00',
                ],
                30 => [
                    'ID' => 30,
                    'post_type' => 'page',
                    'post_status' => 'publish',
                    'post_title' => 'Hakkımızda',
                    'post_name' => 'hakkimizda',
                    'post_content' => '<p>Koşar Grup</p>',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-01-01 00:00:00',
                ],
                31 => [
                    'ID' => 31,
                    'post_type' => 'page',
                    'post_status' => 'publish',
                    'post_title' => 'Sepet',
                    'post_name' => 'sepet',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-01-01 00:00:00',
                ],
                32 => [
                    'ID' => 32,
                    'post_type' => 'page',
                    'post_status' => 'draft',
                    'post_title' => 'Bayi Olmak İstiyorum',
                    'post_name' => '',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '-0001-11-30 00:00:00',
                ],
                944 => [
                    'ID' => 944,
                    'post_type' => 'page',
                    'post_status' => 'publish',
                    'post_title' => 'Anasayfa',
                    'post_name' => 'anasayfa',
                    'post_content' => '',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2025-01-01 00:00:00',
                ],
                40 => [
                    'ID' => 40,
                    'post_type' => 'post',
                    'post_status' => 'publish',
                    'post_title' => 'Vantilatör Seçim Rehberi',
                    'post_name' => 'vantilator-secim-rehberi',
                    'post_content' => '<p>Rehber</p>',
                    'post_excerpt' => '',
                    'post_parent' => 0,
                    'menu_order' => 0,
                    'post_mime_type' => '',
                    'guid' => '',
                    'post_date_gmt' => '2026-01-10 00:00:00',
                ],
            ],
            postMeta: [
                10 => ['_wp_attached_file' => '2025/12/ksv-500.png', '_wp_attachment_image_alt' => 'KSV-500'],
                20 => [
                    '_sku' => 'KSV500',
                    '_regular_price' => '6299',
                    '_sale_price' => '5199',
                    '_price' => '5199',
                    '_manage_stock' => 'no',
                    '_stock_status' => 'instock',
                    '_thumbnail_id' => '10',
                    '_wp_old_slug' => 'eski-ksv-500',
                    'rank_math_title' => 'Koşar KSV-500 | 140W',
                    'rank_math_description' => 'Sanayi tipi vantilatör',
                    'rank_math_focus_keyword' => 'sanayi tipi vantilatör',
                ],
                21 => [
                    '_sku' => 'KSV-VAR',
                    '_manage_stock' => 'no',
                    '_stock_status' => 'instock',
                    '_product_attributes' => serialize([
                        'pa_renk' => [
                            'name' => 'pa_renk',
                            'value' => '',
                            'position' => 0,
                            'is_visible' => 1,
                            'is_variation' => 1,
                            'is_taxonomy' => 1,
                        ],
                    ]),
                ],
                22 => [
                    '_sku' => 'KSV-VAR-B',
                    '_regular_price' => '5299',
                    '_price' => '5299',
                    '_manage_stock' => 'yes',
                    '_stock' => '4',
                    '_stock_status' => 'instock',
                    'attribute_pa_renk' => 'beyaz',
                ],
                23 => [
                    '_sku' => 'KSV-VAR-S',
                    '_regular_price' => '5499',
                    '_price' => '5499',
                    '_manage_stock' => 'yes',
                    '_stock' => '2',
                    '_stock_status' => 'instock',
                    'attribute_pa_renk' => 'siyah',
                ],
                944 => [
                    'rank_math_title' => 'Koşar Grup | Sanayi ve Ev Tipi Vantilatör Üretici Firma',
                    'rank_math_description' => 'Koşar Grup resmi web sitesi. Sanayi tipi vantilatör modelleri.',
                ],
            ],
            terms: [
                15 => ['term_id' => 15, 'name' => 'Vantilatör', 'slug' => 'vantilator'],
                16 => ['term_id' => 16, 'name' => 'Beyaz', 'slug' => 'beyaz'],
                17 => ['term_id' => 17, 'name' => 'Siyah', 'slug' => 'siyah'],
                18 => ['term_id' => 18, 'name' => 'Variable', 'slug' => 'variable'],
            ],
            termTaxonomies: [
                1 => ['term_taxonomy_id' => 1, 'term_id' => 15, 'taxonomy' => 'product_cat', 'parent' => 0, 'description' => '', 'count' => 1],
                2 => ['term_taxonomy_id' => 2, 'term_id' => 16, 'taxonomy' => 'pa_renk', 'parent' => 0, 'description' => '', 'count' => 1],
                3 => ['term_taxonomy_id' => 3, 'term_id' => 17, 'taxonomy' => 'pa_renk', 'parent' => 0, 'description' => '', 'count' => 1],
                4 => ['term_taxonomy_id' => 4, 'term_id' => 18, 'taxonomy' => 'product_type', 'parent' => 0, 'description' => '', 'count' => 1],
            ],
            termRelationships: [
                ['object_id' => 20, 'term_taxonomy_id' => 1],
                ['object_id' => 21, 'term_taxonomy_id' => 1],
                ['object_id' => 21, 'term_taxonomy_id' => 2],
                ['object_id' => 21, 'term_taxonomy_id' => 3],
                ['object_id' => 21, 'term_taxonomy_id' => 4],
            ],
            termMeta: [
                15 => [
                    'kg_long_description' => '<p>Uzun açıklama</p>',
                    'rank_math_title' => 'Vantilatör Fiyatları ve Modelleri 2026 | Koşar Grup',
                ],
            ],
            users: [
                2 => [
                    'ID' => 2,
                    'user_email' => 'musteri@example.com',
                    'user_login' => 'musteri',
                    'user_pass' => $passwordHash,
                ],
            ],
            userMeta: [
                2 => [
                    'wp_capabilities' => serialize(['customer' => true]),
                    'first_name' => 'Ramazan',
                    'last_name' => 'Koşar',
                    'billing_phone' => '05550000000',
                    'billing_address_1' => 'Test cad. 1',
                    'billing_city' => 'İstanbul',
                    'billing_country' => 'TR',
                ],
            ],
            orders: [
                3148 => [
                    'id' => 3148,
                    'status' => 'wc-processing',
                    'currency' => 'TRY',
                    'total_amount' => '5199.00000000',
                    'tax_amount' => '0',
                    'customer_id' => 2,
                    'payment_method' => 'paytr_payment_gateway',
                    'payment_method_title' => 'Kredi Kartı (PayTR)',
                    'customer_note' => '',
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Test',
                    'date_created_gmt' => '2026-05-21 09:21:47',
                ],
            ],
            orderAddresses: [
                3148 => [[
                    'order_id' => 3148,
                    'address_type' => 'billing',
                    'first_name' => 'Ramazan',
                    'last_name' => 'Koşar',
                    'address_1' => 'Test cad. 1',
                    'city' => 'İstanbul',
                    'country' => 'TR',
                    'email' => 'musteri@example.com',
                    'phone' => '05550000000',
                ]],
            ],
            orderItems: [
                3148 => [[
                    'order_item_id' => 1,
                    'order_id' => 3148,
                    'order_item_name' => 'Koşar KSV-500',
                    'order_item_type' => 'line_item',
                ]],
            ],
            orderItemMeta: [
                1 => ['_product_id' => '20', '_qty' => '1', '_line_total' => '5199'],
            ],
            redirections: [[
                'sources' => serialize([['pattern' => 'bilgi', 'comparison' => 'exact']]),
                'url_to' => 'https://kosargrup.com/',
                'header_code' => 301,
                'status' => 'active',
            ]],
            options: [
                'page_on_front' => 944,
            ],
            attributeTaxonomies: [
                ['attribute_name' => 'renk', 'attribute_label' => 'Renk'],
            ],
        );
    }
}
