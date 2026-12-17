<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoRendererTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_uses_live_title_and_a_single_h1(): void
    {
        $html = $this->get('/')
            ->assertOk()
            ->assertSee('<title>Koşar Grup | Sanayi ve Ev Tipi Vantilatör Üretici Firma</title>', false)
            ->assertSee('Kedi ve köpekler için el yapımı oyuncak, kıyafet ve aksesuar', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $this->assertStringContainsString('https://kosargrup.com/', $html);
        $this->assertStringContainsString('kosargrup-logo', $html);
        $this->assertStringContainsString('"@type":"PostalAddress"', $html);
        $this->assertStringContainsString('max-image-preview:large', $html);
        $this->assertStringContainsString('twitter:image', $html);
        $this->assertStringContainsString('rel="preload"', $html);
        $this->assertStringContainsString('as="image"', $html);
        $this->assertStringNotContainsString('slider.webp/', $html);
    }

    public function test_page_body_h1_is_demoted_so_template_stays_unique(): void
    {
        $page = Page::factory()->create([
            'slug' => 'hakkimizda-seo',
            'title' => 'Hakkımızda',
            'content' => '<h1 class="wp">Eski başlık</h1><p>Metin</p>',
        ]);

        $html = $this->get($page->url())->assertOk()->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $this->assertStringContainsString('<h2 class="wp">Eski başlık</h2>', $html);
    }

    public function test_rank_math_title_is_emitted_verbatim(): void
    {
        $product = Product::factory()->priced(1800)->create([
            'name' => 'KSV-500',
            'slug' => 'kosar-ksv-500',
        ]);
        $product->seoMeta()->create([
            'title' => 'Sanayi tipi vantilatör fiyatları',
        ]);

        $this->get($product->url())
            ->assertOk()
            ->assertSee('<title>Sanayi tipi vantilatör fiyatları</title>', false)
            ->assertDontSee('Sanayi tipi vantilatör fiyatları | Koşar Grup', false)
            ->assertSee('https://kosargrup.com/urun/kosar-ksv-500/', false);
    }

    public function test_product_pages_emit_canonical_og_and_a_single_schema_graph(): void
    {
        $product = Product::factory()->priced(5001)->create([
            'name' => 'KSV-600 Sanayi Tipi Vantilatör',
            'slug' => 'kosar-ksv-600-sanayi-tipi-vantilator-24-ayakli',
            'sku' => 'KSV-600',
        ]);

        $html = $this->get('/urun/'.$product->slug.'/')
            ->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee('https://kosargrup.com/urun/'.$product->slug.'/', false)
            ->assertSee('og:title', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('<h1', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $this->assertSame(1, substr_count($html, 'application/ld+json'));
    }

    public function test_category_pages_have_a_single_visible_h1(): void
    {
        $category = ProductCategory::factory()->create([
            'name' => 'Vantilatör',
            'slug' => 'vantilator',
            'heading' => 'Vantilatör Fiyatları ve Modelleri',
        ]);

        $html = $this->get('/urun-kategori/vantilator/')
            ->assertOk()
            ->assertSee('Vantilatör Fiyatları ve Modelleri', false)
            ->assertDontSee('position:absolute;left:-9999px', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $this->assertStringContainsString('https://kosargrup.com/urun-kategori/vantilator/', $html);
    }

    public function test_category_schema_includes_item_list_for_visible_products(): void
    {
        $category = ProductCategory::factory()->create([
            'name' => 'Sanayi',
            'slug' => 'itemlist-kat',
            'heading' => 'Sanayi Vantilatörleri',
        ]);
        $product = Product::factory()->create([
            'name' => 'Liste Ürünü',
            'slug' => 'liste-urunu',
        ]);
        $category->products()->attach($product);

        $html = $this->get('/urun-kategori/itemlist-kat/')->assertOk()->getContent();

        $this->assertStringContainsString('"@type":"ItemList"', $html);
        $this->assertStringContainsString('"@type":"CollectionPage"', $html);
        $this->assertStringContainsString('"name":"Liste Ürünü"', $html);
        $this->assertStringContainsString('https://kosargrup.com/urun/liste-urunu/', $html);
    }

    public function test_schema_additional_and_twitter_card_from_seo_meta(): void
    {
        $product = Product::factory()->priced(200)->create(['slug' => 'schema-extra']);
        $product->seoMeta()->create([
            'twitter_card' => 'summary',
            'schema_additional' => [
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => [
                        [
                            '@type' => 'Question',
                            'name' => 'Ek soru?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Ek cevap.',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $html = $this->get($product->url())->assertOk()->getContent();

        $this->assertStringContainsString('name="twitter:card" content="summary"', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('Ek soru?', $html);
    }

    public function test_legacy_pretty_pagination_is_noindex_follow_and_self_canonical(): void
    {
        $category = ProductCategory::factory()->create(['slug' => 'sayfali']);
        $products = Product::factory()->count(9)->create();
        $category->products()->attach($products);

        $this->get('/urun-kategori/sayfali/?page=2')
            ->assertStatus(301)
            ->assertRedirect('/urun-kategori/sayfali/page/2/');

        $this->get('/urun-kategori/sayfali/page/2/')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertDontSee('name="robots" content="index, follow', false)
            ->assertSee('Sayfa 2', false)
            ->assertSee('<link rel="canonical" href="https://kosargrup.com/urun-kategori/sayfali/page/2/">', false)
            ->assertSee('<link rel="prev" href="https://kosargrup.com/urun-kategori/sayfali/">', false);

        // Page 1 stays indexable.
        $this->get('/urun-kategori/sayfali/')
            ->assertOk()
            ->assertSee('index, follow', false);

        $this->get('/urun-kategori/sayfali/page/99/')->assertNotFound();
    }

    public function test_legacy_post_category_archive_remains_available(): void
    {
        $category = PostCategory::query()->create([
            'name' => 'Rehber',
            'slug' => 'rehber',
            'description' => 'Ürün seçim rehberleri.',
        ]);
        $post = Post::factory()->create();
        $category->posts()->attach($post);

        $this->get('/category/rehber/')
            ->assertOk()
            ->assertSee('<h1 class="text-3xl font-medium text-gray-950">Rehber</h1>', false)
            ->assertSee('https://kosargrup.com/category/rehber/', false);

        $this->get('/sitemap-post-categories.xml')
            ->assertOk()
            ->assertSee('https://kosargrup.com/category/rehber/', false);

        $this->get('/category-sitemap.xml')
            ->assertRedirect('/sitemap-post-categories.xml');
    }

    public function test_query_parameters_are_noindex_and_canonical_stays_clean(): void
    {
        $category = ProductCategory::factory()->create(['slug' => 'vantilator']);

        $this->get('/urun-kategori/vantilator/?sort=price-asc')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee('https://kosargrup.com'.$category->url(), false);

        $this->get('/urun-kategori/vantilator/?per_page=8')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee('https://kosargrup.com'.$category->url(), false);

        $this->get('/urun-kategori/vantilator/?filter[brand]=x')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee('<link rel="canonical" href="https://kosargrup.com'.$category->url().'">', false);
    }

    public function test_absolute_seo_meta_canonical_is_rewritten_to_canonical_host(): void
    {
        $product = Product::factory()->priced(1200)->create([
            'name' => 'Canonical Host Lock',
            'slug' => 'canonical-host-lock',
        ]);
        $product->seoMeta()->create([
            'canonical' => 'http://localhost:8000/urun/canonical-host-lock/',
        ]);

        $html = $this->get($product->url())->assertOk()->getContent();

        $this->assertStringContainsString(
            '<link rel="canonical" href="https://kosargrup.com/urun/canonical-host-lock/">',
            $html,
        );
        $this->assertStringNotContainsString(
            '<link rel="canonical" href="http://localhost:8000/urun/canonical-host-lock/">',
            $html,
        );
        $this->assertStringNotContainsString(
            'property="og:url" content="http://localhost:8000/urun/canonical-host-lock/"',
            $html,
        );
    }

    public function test_robots_txt_does_not_disallow_filter_query_used_by_catalog(): void
    {
        $body = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Disallow: /*?filter_', $body);
        $this->assertStringNotContainsString('Disallow: /*?filter=', $body);
    }

    public function test_product_page_does_not_emit_fake_cart_social_proof(): void
    {
        $product = Product::factory()->priced(900)->create([
            'name' => 'No Fake Proof',
            'slug' => 'no-fake-proof',
        ]);

        $this->get($product->url())
            ->assertOk()
            ->assertDontSee('kişinin</strong> sepetine eklendi', false)
            ->assertDontSee('product-people-added', false);
    }

    public function test_vantilator_page_canonical_points_to_the_category_pillar(): void
    {
        Page::factory()->create(['slug' => 'vantilator', 'title' => 'Vantilatör']);

        $this->get('/vantilator/')
            ->assertOk()
            ->assertSee('https://kosargrup.com/urun-kategori/vantilator/', false);
    }

    public function test_pillar_blog_posts_canonical_to_their_category(): void
    {
        Post::factory()->create([
            'slug' => 'en-iyi-sanayi-tipi-vantilator',
            'title' => 'En iyi sanayi tipi vantilatör',
        ]);

        $this->get('/en-iyi-sanayi-tipi-vantilator/')
            ->assertOk()
            ->assertSee('https://kosargrup.com/urun-kategori/vantilator/sanayi-tipi-vantilator/', false);
    }

    public function test_article_schema_includes_publisher_and_modified_date(): void
    {
        $post = Post::factory()->create([
            'slug' => 'schema-rehberi',
            'title' => 'Schema Rehberi',
        ]);

        $this->get($post->url())
            ->assertOk()
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"mainEntityOfPage":{"@type":"WebPage"', false)
            ->assertSee('"dateModified":"'.$post->updated_at->toAtomString().'"', false)
            ->assertSee('"publisher":{"@id":"https://kosargrup.com/#organization"}', false);
    }

    public function test_seasonal_posts_canonical_to_evergreen_targets_when_they_exist(): void
    {
        Post::factory()->create([
            'slug' => 'duvar-tipi-vantilator-modelleri-rehberi-2026',
            'title' => 'Duvar tipi rehber',
        ]);
        Post::factory()->create([
            'slug' => 'yazin-duvar-tipi-vantilator-modelleri-rehberi-2026',
            'title' => 'Yazın duvar tipi',
        ]);

        $this->get('/yazin-duvar-tipi-vantilator-modelleri-rehberi-2026/')
            ->assertOk()
            ->assertSee('https://kosargrup.com/duvar-tipi-vantilator-modelleri-rehberi-2026/', false);
    }

    public function test_legacy_product_and_hub_urls_redirect(): void
    {
        $this->get('/urun/kosar-ksv-d500-sanayi-tipi-vantilator-20-inc-duvar-tipi/')
            ->assertRedirect('/urun/kosar-ksv-dk500-uzaktan-kumandali-sanayi-tipi-vantilator/')
            ->assertStatus(301);

        $this->get('/urun/kosar-ksv-d750-sanayi-tipi-vantilator-30-inc-duvar-tipi/')
            ->assertRedirect('/urun/kosar-ksv-d750-sanayi-tipi-vantilator-30-duvar-tipi/');

        $this->get('/sanayi-tipi-vantilator/')
            ->assertRedirect('/urun-kategori/vantilator/sanayi-tipi-vantilator/');

        $this->get('/magaza/')
            ->assertRedirect('/urun-kategori/vantilator/')
            ->assertStatus(301);
    }

    public function test_legacy_rule_matrix_can_publish_explicit_gone_responses(): void
    {
        config([
            'kosar.seo.legacy_redirects' => [[
                'source' => '/eski-etiket/',
                'target' => null,
                'status' => 410,
                'notes' => 'İçeriği ve eşdeğer hedefi olmayan eski taksonomi',
            ]],
        ]);

        $this->artisan('kosar:sync-seo-rules')->assertSuccessful();

        $this->get('/eski-etiket/')->assertGone();
        $this->assertDatabaseHas('redirects', [
            'source_path' => '/eski-etiket/',
            'target_path' => null,
            'status_code' => 410,
        ]);
    }

    public function test_wordpress_search_query_redirects_to_laravel_search(): void
    {
        $this->get('/?s=vantilator')
            ->assertRedirect(route('search', ['q' => 'vantilator']))
            ->assertStatus(301);

        $this->get(route('search', ['q' => 'vantilator']))
            ->assertOk()
            ->assertSee('noindex, follow', false);
    }

    public function test_robots_and_sitemap_index_are_public(): void
    {
        $product = Product::factory()->create(['slug' => 'ksv-500']);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /sepet/', false)
            ->assertSee('Disallow: /feeds/', false)
            ->assertSee('Disallow: /yonetim', false)
            ->assertSee('Disallow: /?s=', false)
            ->assertSee('Disallow: /*?add-to-cart=', false)
            ->assertSee('Disallow: /*?orderby=', false)
            ->assertSee('Sitemap: https://kosargrup.com/sitemap_index.xml', false)
            ->assertSee('Sitemap: https://kosargrup.com/sitemap.xml', false)
            ->assertDontSee('sitemap_index.xml/', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('sitemap-products.xml', false)
            ->assertSee('sitemap-pages.xml', false)
            ->assertSee('sitemap-tags.xml', false);

        $this->get('/sitemap_index.xml')
            ->assertOk()
            ->assertSee('sitemap-products.xml', false)
            ->assertSee('sitemap-tags.xml', false);

        $this->get('/product-sitemap.xml')
            ->assertRedirect('/sitemap-products.xml');

        $this->get('/sitemap-products.xml')
            ->assertOk()
            ->assertSee('https://kosargrup.com/urun/ksv-500/', false)
            ->assertDontSee($product->name, false);
    }

    public function test_changing_a_product_slug_writes_a_redirect(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['slug' => 'eski-urun']);

        $this->actingAs($user)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'slug' => 'yeni-urun',
                'type' => ProductType::Simple->value,
                'status' => ProductStatus::Published->value,
                'regular_price' => $product->regular_price,
                'tax_rate' => 20,
                'stock_status' => 'instock',
                'catalog_visibility' => 'visible',
                'manage_stock' => '1',
                'stock_quantity' => $product->stock_quantity,
                'free_shipping' => '1',
                'show_installments' => '1',
                'bulk_quote_enabled' => '1',
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('redirects', [
            'source_path' => '/urun/eski-urun/',
            'target_path' => '/urun/yeni-urun/',
            'status_code' => 301,
        ]);

        $this->get('/urun/eski-urun/')->assertRedirect('/urun/yeni-urun/');
    }

    public function test_admin_can_manage_redirects(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.seo.index'))
            ->assertOk()
            ->assertSee('Canonical host', false)
            ->assertSee('Yayın özeti', false)
            ->assertSee('SEO geçiş karşılaştırması', false)
            ->assertSee('/magaza/', false);

        $this->actingAs($user)
            ->post(route('admin.redirects.store'), [
                'source_path' => '/eski-kampanya/',
                'target_path' => '/blog/',
                'status_code' => 301,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.redirects.index'));

        $this->get('/eski-kampanya/')->assertRedirect('/blog/');
    }

    public function test_content_editor_can_open_seo_but_sales_cannot(): void
    {
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::SEO_MANAGE,
            Permissions::REDIRECTS_MANAGE,
        ])->create();

        $sales = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::ORDERS_VIEW,
        ])->create();

        $this->actingAs($editor)->get(route('admin.redirects.index'))->assertOk();
        $this->actingAs($sales)->get(route('admin.redirects.index'))->assertForbidden();
        $this->actingAs($sales)->get(route('admin.seo.index'))->assertForbidden();
    }

    public function test_noindex_products_are_excluded_from_the_sitemap(): void
    {
        $hidden = Product::factory()->create(['slug' => 'gizli-seo']);
        $hidden->seoMeta()->create([
            'title' => 'Gizli',
            'is_indexable' => false,
            'is_followable' => true,
        ]);

        $this->get('/sitemap-products.xml')
            ->assertOk()
            ->assertDontSee('/urun/gizli-seo/', false);
    }

    public function test_product_schema_includes_gtin_when_barcode_is_set(): void
    {
        $product = Product::factory()->priced(4199)->create([
            'name' => 'Aero Mini 12',
            'slug' => 'kosar-aeromini-12-schema',
            'sku' => 'AEROMINI-12',
            'barcode' => '8692700678553',
        ]);

        $this->get($product->url())
            ->assertOk()
            ->assertSee('"gtin":"8692700678553"', false)
            ->assertSee('"gtin13":"8692700678553"', false)
            ->assertSee('"@type":"MerchantReturnPolicy"', false)
            ->assertSee('"returnFees":"https://schema.org/ReturnFeesCustomerResponsibility"', false)
            ->assertSee('"@type":"ShippingDeliveryTime"', false)
            ->assertSee('"itemCondition":"https://schema.org/NewCondition"', false)
            ->assertSee('"@type":"ImageObject"', false);
    }

    public function test_product_schema_includes_price_valid_until_and_aggregate_rating(): void
    {
        $product = Product::factory()->priced(2500)->create([
            'slug' => 'seo-rating-product',
            'average_rating' => 4.5,
            'review_count' => 3,
        ]);

        \App\Models\ProductReview::query()->create([
            'product_id' => $product->id,
            'author_name' => 'Ayşe Yılmaz',
            'rating' => 5,
            'title' => 'Çok memnunum',
            'body' => 'Hızlı kargo, sessiz çalışma.',
            'approved' => true,
        ]);

        $html = $this->get($product->url())->assertOk()->getContent();

        $this->assertStringContainsString('"priceValidUntil"', $html);
        $this->assertStringContainsString('"@type":"AggregateRating"', $html);
        $this->assertStringContainsString('"ratingValue":4.5', $html);
        $this->assertStringContainsString('"reviewCount":3', $html);
        $this->assertStringContainsString('"@type":"Review"', $html);
        $this->assertStringContainsString('Ayşe Yılmaz', $html);
        $this->assertStringContainsString('"@type":"Offer"', $html);
        $this->assertStringContainsString('"price":2500', $html);
    }

    public function test_variable_product_schema_uses_aggregate_offer(): void
    {
        $product = Product::factory()->create([
            'slug' => 'seo-variable-fan',
            'type' => ProductType::Variable,
            'regular_price' => null,
            'sale_price' => null,
        ]);

        \App\Models\ProductVariation::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'regular_price' => 1000,
            'sale_price' => null,
        ]);
        \App\Models\ProductVariation::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'regular_price' => 1800,
            'sale_price' => null,
        ]);

        $this->get($product->url())
            ->assertOk()
            ->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('"lowPrice":1000', false)
            ->assertSee('"highPrice":1800', false)
            ->assertSee('"offerCount":2', false);
    }

    public function test_force_noindex_blocks_robots_and_meta(): void
    {
        config(['kosar.seo.force_noindex' => true]);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /', false)
            ->assertDontSee('Sitemap:', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('noindex, nofollow', false);
    }

    public function test_branded_404_is_noindex_and_keeps_http_404(): void
    {
        $this->get('/bu-sayfa-kesinlikle-yok-xyz/')
            ->assertNotFound()
            ->assertSee('Sayfa bulunamadı', false)
            ->assertSee('noindex, follow', false)
            ->assertSee('Ürünlere göz at', false);
    }

    public function test_empty_product_tag_archive_is_noindex(): void
    {
        \App\Models\ProductTag::factory()->create([
            'name' => 'Boş Etiket',
            'slug' => 'bos-etiket',
        ]);

        $this->get('/urun-etiket/bos-etiket/')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee('Bu etikette henüz ürün yok.', false);
    }

    public function test_product_breadcrumb_uses_seo_breadcrumb_title(): void
    {
        $category = ProductCategory::factory()->create([
            'name' => 'Kategori Adı',
            'slug' => 'breadcrumb-kat',
        ]);
        $category->seoMeta()->create([
            'breadcrumb_title' => 'SEO Kategori Kıtır',
        ]);

        $product = Product::factory()->priced(500)->create([
            'name' => 'Ürün Uzun Adı',
            'slug' => 'breadcrumb-urun',
        ]);
        $product->categories()->attach($category->id);
        $product->seoMeta()->create([
            'breadcrumb_title' => 'SEO Ürün Kıtır',
        ]);

        $html = $this->get($product->url())->assertOk()->getContent();

        $this->assertStringContainsString('SEO Kategori Kıtır', $html);
        $this->assertStringContainsString('SEO Ürün Kıtır', $html);
        $this->assertStringContainsString('"name":"SEO Kategori Kıtır"', $html);
        $this->assertStringContainsString('"name":"SEO Ürün Kıtır"', $html);
    }

    public function test_google_site_verification_meta_when_configured(): void
    {
        config(['kosar.seo.google_site_verification' => 'token-abc-123']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="google-site-verification" content="token-abc-123">', false);
    }

    public function test_home_emits_og_image_dimensions_and_optional_twitter_site(): void
    {
        config([
            'kosar.seo.twitter_site' => 'kosargrup',
            'kosar.seo.default_og_image_width' => 1200,
            'kosar.seo.default_og_image_height' => 630,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('property="og:image:width" content="1200"', $html);
        $this->assertStringContainsString('property="og:image:height" content="630"', $html);
        $this->assertStringContainsString('name="twitter:site" content="@kosargrup"', $html);
    }

    public function test_product_og_image_uses_media_dimensions(): void
    {
        $media = \App\Models\Media::factory()->create([
            'width' => 800,
            'height' => 600,
            'legacy_path' => '/wp-content/uploads/2026/01/urun-og.jpg',
        ]);

        $product = Product::factory()->priced(100)->create([
            'slug' => 'og-boyut-urun',
        ]);
        $product->attachMedia($media, 'featured', 0);

        $this->get($product->url())
            ->assertOk()
            ->assertSee('property="og:image:width" content="800"', false)
            ->assertSee('property="og:image:height" content="600"', false)
            ->assertSee('rel="preload"', false)
            ->assertSee('as="image"', false);
    }

    public function test_tag_sitemap_includes_only_non_empty_indexable_tags(): void
    {
        $withProduct = \App\Models\ProductTag::factory()->create([
            'name' => 'Dolu Etiket',
            'slug' => 'dolu-etiket',
        ]);
        $empty = \App\Models\ProductTag::factory()->create([
            'name' => 'Boş Sitemap',
            'slug' => 'bos-sitemap',
        ]);
        $noindex = \App\Models\ProductTag::factory()->create([
            'name' => 'Noindex Etiket',
            'slug' => 'noindex-etiket',
        ]);
        $noindex->seoMeta()->create(['is_indexable' => false]);

        $product = Product::factory()->create(['slug' => 'etiketli-urun']);
        $product->tags()->attach([$withProduct->id, $noindex->id]);

        $this->get('/sitemap-tags.xml')
            ->assertOk()
            ->assertSee('https://kosargrup.com/urun-etiket/dolu-etiket/', false)
            ->assertDontSee('bos-sitemap', false)
            ->assertDontSee('noindex-etiket', false);

        $this->get('/product_tag-sitemap.xml')
            ->assertRedirect('/sitemap-tags.xml');
    }
}
