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
            ->assertSee('Teknoloji İle Konforu Buluşturuyoruz !', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $this->assertStringContainsString('https://kosargrup.com/', $html);
        $this->assertStringContainsString('kosargrup-logo', $html);
        $this->assertStringContainsString('"@type":"PostalAddress"', $html);
        $this->assertStringContainsString('max-image-preview:large', $html);
        $this->assertStringContainsString('twitter:image', $html);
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

    public function test_legacy_pretty_pagination_is_indexable_and_self_canonical(): void
    {
        $category = ProductCategory::factory()->create(['slug' => 'sayfali']);
        $products = Product::factory()->count(9)->create();
        $category->products()->attach($products);

        $this->get('/urun-kategori/sayfali/?page=2')
            ->assertStatus(301)
            ->assertRedirect('/urun-kategori/sayfali/page/2/');

        $this->get('/urun-kategori/sayfali/page/2/')
            ->assertOk()
            ->assertSee('index, follow', false)
            ->assertSee('Sayfa 2', false)
            ->assertSee('<link rel="canonical" href="https://kosargrup.com/urun-kategori/sayfali/page/2/">', false)
            ->assertSee('<link rel="prev" href="https://kosargrup.com/urun-kategori/sayfali/">', false);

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
            ->assertSee('sitemap-pages.xml', false);

        $this->get('/sitemap_index.xml')
            ->assertOk()
            ->assertSee('sitemap-products.xml', false);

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
}
