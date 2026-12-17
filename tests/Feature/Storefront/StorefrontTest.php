<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\BulkQuote;
use App\Models\ContactInquiry;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_renders_the_storefront_layout(): void
    {
        $category = ProductCategory::factory()->create(['name' => 'Vantilatör', 'slug' => 'vantilator']);
        $product = Product::factory()->create(['name' => '20 inç sanayi vantilatörü']);
        $product->categories()->attach($category);

        $html = $this->get('/')
            ->assertOk()
            // Ortak düzen: başlık, alt bilgi, çerez, WhatsApp.
            ->assertSee('Koşar Grup | Sanayi ve Ev Tipi Vantilatör Üretici Firma', false)
            ->assertSee('/wp-content/uploads/2025/11/kosargrup-logo-1728543793-1.svg', false)
            ->assertSee('visa.svg', false)
            ->assertSee('data-panel-open="search"', false)
            ->assertSee('Mağaza', false)
            ->assertSee('Kategoriler', false)
            ->assertSee('Kabul et', false)
            ->assertSee('Çerez Ayarları', false)
            ->assertSee('/gizlilik-politikasi/', false)
            ->assertSee('/kvkk-aydinlatma-metni/', false)
            ->assertSee('WhatsApp', false)
            // BF Pet ana sayfası: hero, pati hızlı erişim, ürün şeritleri.
            ->assertSee('Kedi ve köpekler için el yapımı oyuncak, kıyafet ve aksesuar', false)
            ->assertSee('home-paw-schema__grid', false)
            ->assertSee('id="yeni-gelenler"', false)
            ->assertSee('Yeni Gelenler', false)
            ->assertSee('Çok Satanlar', false)
            ->assertSee('Öne Çıkan Kategoriler', false)
            ->assertSee('Vantilatör', false)
            ->assertSee('20 inç sanayi vantilatörü', false)
            ->assertSee('/urun/'.$product->slug.'/', false)
            ->assertSee('Sepete Ekle', false)
            ->assertSee('Müşteri ve Teknik Destek', false)
            ->assertDontSee('İndirimdekiler', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
    }

    public function test_the_homepage_shows_brand_rails_with_configured_headings(): void
    {
        $lupox = Brand::factory()->create(['name' => 'LUPOX', 'slug' => 'lupox']);
        $mynx = Brand::factory()->create(['name' => 'MYNX', 'slug' => 'mynx']);
        Product::factory()->create(['name' => 'Örgü köpek tasması', 'brand_id' => $lupox->id]);
        Product::factory()->create(['name' => 'Örgü kedi oyuncağı', 'brand_id' => $mynx->id]);
        config(['bfpet.b2c.brands.mynx.heading' => 'MYNX Kediler']);

        $this->get('/')
            ->assertOk()
            ->assertSee('LUPOX Köpek Ürünleri', false)
            ->assertSee('Örgü köpek tasması', false)
            ->assertSee('MYNX Kediler', false)
            ->assertSee('Örgü kedi oyuncağı', false);
    }

    public function test_the_homepage_lists_products_that_are_currently_on_sale(): void
    {
        Product::factory()->priced(2500)->onSale(1999)->create([
            'name' => 'Kampanyalı duvar tipi vantilatör',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kampanyalı duvar tipi vantilatör', false)
            ->assertSee('%20', false)
            ->assertDontSee('İndirimdekiler', false);
    }

    public function test_product_urls_keep_the_woocommerce_pattern_and_trailing_slash(): void
    {
        $product = Product::factory()->priced(5001)->create([
            'name' => 'Sanayi tipi vantilatör',
            'slug' => 'sanayi-tipi-vantilator',
            'sku' => 'KG-5001',
            'faq' => [
                ['question' => 'Garanti süresi nedir?', 'answer' => '2 yıl resmi garanti geçerlidir.'],
            ],
        ]);

        $html = $this->get('/urun/sanayi-tipi-vantilator/')
            ->assertOk()
            ->assertSee('Sanayi tipi vantilatör', false)
            ->assertSee('KG-5001', false)
            ->assertSee('3 taksit', false)
            ->assertSee('Bu üründe kargo ücretsiz', false)
            ->assertSee('Stokta Var', false)
            ->assertSee('Açıklama', false)
            ->assertSee('Taksit Seçenekleri', false)
            ->assertSee('Sık Sorulan Sorular', false)
            ->assertSee('Sepete Ekle', false)
            ->assertSee('Hemen Al', false)
            ->assertSee('Teklif Al', false)
            ->assertSee('Soru sorun', false)
            ->assertSee('Paylaş', false)
            ->assertSee('WhatsApp', false)
            ->assertSee("WhatsApp'tan Sipariş Ver", false)
            ->assertSee('wa.me/905343451073', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
    }

    public function test_draft_products_are_not_public(): void
    {
        $product = Product::factory()->draft()->create(['slug' => 'gizli-urun']);

        $this->get('/urun/gizli-urun/')->assertNotFound();
        $this->get('/')->assertDontSee($product->name, false);
    }

    public function test_nested_category_urls_list_descendant_products(): void
    {
        $root = ProductCategory::factory()->create(['name' => 'Vantilatör', 'slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create([
            'name' => 'Sanayi tipi',
            'slug' => 'sanayi-tipi',
        ]);
        $product = Product::factory()->create(['name' => 'Duvar tipi vantilatör']);
        $product->categories()->attach($child);

        $this->get('/urun-kategori/vantilator/sanayi-tipi/')
            ->assertOk()
            ->assertSee('Sanayi tipi', false)
            ->assertSee('Duvar tipi vantilatör', false);

        $this->get('/urun-kategori/vantilator/')
            ->assertOk()
            ->assertSee('Duvar tipi vantilatör', false)
            ->assertSee('Sanayi tipi', false)
            ->assertSee('sonucun tümü gösteriliyor', false)
            ->assertSee('Varsayılan sıralama', false)
            ->assertSee('Vantilatör Modeli', false)
            ->assertSee('Ürünleri filtrele', false);
    }

    public function test_category_filters_narrow_products_and_are_noindex(): void
    {
        $root = ProductCategory::factory()->create(['name' => 'Vantilatör', 'slug' => 'vantilator']);
        $standing = ProductCategory::factory()->childOf($root)->create([
            'name' => 'Ayaklı vantilatör',
            'slug' => 'ayakli-vantilator',
        ]);
        $wall = ProductCategory::factory()->childOf($root)->create([
            'name' => 'Duvar tipi',
            'slug' => 'duvar-tipi-vantilator',
        ]);
        $cheap = Product::factory()->priced(2000)->create(['name' => 'Ayaklı model']);
        $cheap->categories()->attach($standing);
        $expensive = Product::factory()->priced(8000)->create(['name' => 'Duvar model']);
        $expensive->categories()->attach($wall);

        $this->get('/urun-kategori/vantilator/?filter[]=ayakli-vantilator')
            ->assertOk()
            ->assertSee('Ayaklı model', false)
            ->assertDontSee('Duvar model', false)
            ->assertSee('noindex, follow', false)
            ->assertSee('https://kosargrup.com/urun-kategori/vantilator/', false);

        $this->get('/urun-kategori/vantilator/?min_price=5000')
            ->assertOk()
            ->assertSee('Duvar model', false)
            ->assertDontSee('Ayaklı model', false)
            ->assertSee('noindex, follow', false);
    }

    public function test_hidden_categories_return_not_found(): void
    {
        $category = ProductCategory::factory()->hidden()->create(['slug' => 'gizli-kategori']);

        $this->get('/urun-kategori/'.$category->slug.'/')->assertNotFound();
    }

    public function test_tag_pages_list_assigned_products(): void
    {
        $tag = ProductTag::factory()->create(['name' => 'Endüstriyel', 'slug' => 'endustriyel']);
        $product = Product::factory()->create(['name' => 'Etiketli ürün']);
        $product->tags()->attach($tag);

        $this->get('/urun-etiket/endustriyel/')
            ->assertOk()
            ->assertSee('Endüstriyel', false)
            ->assertSee('Etiketli ürün', false);
    }

    public function test_root_pages_and_posts_are_resolved_from_the_url_map(): void
    {
        $page = Page::factory()->create([
            'title' => 'Hakkımızda',
            'slug' => 'hakkimizda',
            'content' => 'Koşar Grup hakkında.',
        ]);
        $post = Post::factory()->create([
            'title' => '20 inç vantilatör rehberi',
            'slug' => '20-inc-vantilator-rehberi',
            'content' => 'Rehber içeriği.',
        ]);

        $this->get('/hakkimizda/')
            ->assertOk()
            ->assertSee('Hakkımızda', false)
            ->assertSee('Koşar Grup hakkında.', false);

        $this->get('/20-inc-vantilator-rehberi/')
            ->assertOk()
            ->assertSee('20 inç vantilatör rehberi', false)
            ->assertSee('Rehber içeriği.', false);

        $this->get('/blog/')
            ->assertOk()
            ->assertSee('20 inç vantilatör rehberi', false)
            ->assertSee($post->url(), false);

        $this->assertSame('/hakkimizda/', $page->url());
    }

    public function test_draft_and_scheduled_content_is_not_public(): void
    {
        Page::factory()->draft()->create(['slug' => 'taslak-sayfa']);
        Post::factory()->draft()->create(['slug' => 'taslak-yazi', 'title' => 'Taslak yazı']);
        Post::factory()->scheduled()->create(['slug' => 'zamanlanmis-yazi', 'title' => 'Zamanlanmış yazı']);

        $this->get('/taslak-sayfa/')->assertNotFound();
        $this->get('/taslak-yazi/')->assertNotFound();
        $this->get('/zamanlanmis-yazi/')->assertNotFound();
        $this->get('/blog/')->assertDontSee('Zamanlanmış yazı', false);
    }

    public function test_search_finds_visible_products_and_is_not_indexable(): void
    {
        $match = Product::factory()->create(['name' => 'Aspiratör 500', 'sku' => 'ASP-500']);
        Product::factory()->create(['name' => 'Aspiratör vitrin']);
        Product::factory()->create(['name' => 'Aspiratör katalog', 'catalog_visibility' => 'catalog']);

        $this->get('/ara/?q=Aspiratör')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee('Aspiratör vitrin', false)
            ->assertDontSee('Aspiratör katalog', false);

        $this->get('/ara/?q=ASP-500')
            ->assertOk()
            ->assertSee($match->name, false);
    }

    public function test_cart_checkout_and_account_are_not_indexable(): void
    {
        $this->get('/sepet/')
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Sepetiniz', false);

        $this->get('/odeme/')
            ->assertRedirect('/sepet/');

        $this->get('/hesabim/')
            ->assertRedirect(route('account.login'));

        $this->get('/hesabim/giris')
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Giriş yap', false)
            ->assertSee('Parolamı unuttum', false);
    }

    public function test_a_bulk_quote_can_be_submitted_without_live_writes(): void
    {
        $product = Product::factory()->create();

        $this->from('/teklif/?product='.$product->id)
            ->post('/teklif', [
                'product_id' => $product->id,
                'quantity' => 5,
                'name' => 'Ayşe Yılmaz',
                'phone' => '05551234567',
                'email' => 'ayse@example.com',
                'city' => 'İstanbul',
                'kvkk_accepted' => '1',
            ])
            ->assertRedirect('/teklif/')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('bulk_quotes', [
            'product_id' => $product->id,
            'email' => 'ayse@example.com',
            'name' => 'Ayşe Yılmaz',
        ]);

        $quote = BulkQuote::query()->first();
        $this->assertNotNull($quote);
        $this->assertStringStartsWith('TKL-'.now()->format('Ymd'), $quote->reference);
    }

    public function test_quote_requires_kvkk_acceptance(): void
    {
        $this->from('/teklif/')
            ->post('/teklif', [
                'quantity' => 5,
                'name' => 'Ayşe Yılmaz',
                'phone' => '05551234567',
                'email' => 'ayse@example.com',
            ])
            ->assertRedirect('/teklif/')
            ->assertSessionHasErrors('kvkk_accepted');
    }

    public function test_the_contact_page_keeps_its_url_and_stores_the_message_locally(): void
    {
        Page::factory()->create([
            'title' => 'İletişim',
            'slug' => 'iletisim',
            'content' => 'Mağaza adresimiz.',
        ]);

        $html = $this->get('/iletisim/')
            ->assertOk()
            ->assertSee('İletişim', false)
            ->assertSee('İletişim Bilgileri', false)
            ->assertSee('Mağazamız', false)
            ->assertSee('Adınız', false)
            ->assertSee('index, follow', false)
            ->assertDontSee('Your name', false)
            ->assertDontSee('wpcf7', false)
            ->getContent();

        $this->assertSame(1, substr_count(strtolower($html), '<h1'));

        $this->from('/iletisim/')
            ->post(route('contact.store'), [
                'name' => 'Ayşe Yılmaz',
                'phone' => '05551234567',
                'email' => 'ayse@example.com',
                'subject' => 'Ürün danışmanlığı',
                'message' => 'KSV-500 hakkında bilgi almak istiyorum.',
                'kvkk_accepted' => '1',
            ])
            ->assertRedirect('/iletisim/')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('contact_inquiries', [
            'email' => 'ayse@example.com',
            'subject' => 'Ürün danışmanlığı',
            'name' => 'Ayşe Yılmaz',
        ]);
    }

    public function test_contact_honeypot_is_discarded_without_saving(): void
    {
        Page::factory()->create(['slug' => 'iletisim', 'title' => 'İletişim']);

        $this->from('/iletisim/')
            ->post(route('contact.store'), [
                'name' => 'Bot',
                'phone' => '05551234567',
                'email' => 'bot@example.com',
                'subject' => 'Spam',
                'message' => 'spam',
                'kvkk_accepted' => '1',
                'website' => 'https://spam.example',
            ])
            ->assertRedirect('/iletisim/')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('contact_inquiries', ['email' => 'bot@example.com']);
        $this->assertSame(0, ContactInquiry::query()->count());
    }

    public function test_blog_posts_list_related_articles_from_the_same_category(): void
    {
        $category = PostCategory::factory()->create(['name' => 'Rehber']);
        $post = Post::factory()->create([
            'title' => 'Sanayi tipi seçim',
            'slug' => 'sanayi-tipi-secim',
        ]);
        $related = Post::factory()->create([
            'title' => 'Watt hesabı',
            'slug' => 'watt-hesabi',
        ]);
        $other = Post::factory()->create([
            'title' => 'Kurumsal haber',
            'slug' => 'kurumsal-haber',
        ]);
        $post->categories()->attach($category);
        $related->categories()->attach($category);

        $this->get('/sanayi-tipi-secim/')
            ->assertOk()
            ->assertSee('İlgili yazılar', false)
            ->assertSee('Watt hesabı', false)
            ->assertDontSee('Kurumsal haber', false);

        $this->get('/blog/')
            ->assertOk()
            ->assertSee('Rehber', false)
            ->assertSee($other->title, false);
    }

    public function test_admin_routes_are_not_captured_by_the_storefront_catchall(): void
    {
        $this->get('/yonetim/giris')
            ->assertOk()
            ->assertSee('Panel Girişi', false);
    }

    public function test_header_menu_renders_three_levels_and_blog_archive(): void
    {
        $root = ProductCategory::factory()->create(['name' => 'Vantilatör', 'slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create([
            'name' => 'Ayaklı Vantilatör',
            'slug' => 'ayakli-vantilator',
        ]);

        $menu = Menu::query()->create(['name' => 'Menu 1', 'location' => 'header']);
        $products = MenuItem::query()->create([
            'menu_id' => $menu->id,
            'label' => 'Ürünler',
            'url' => '#',
            'position' => 1,
        ]);
        $parentItem = MenuItem::query()->create([
            'menu_id' => $menu->id,
            'parent_id' => $products->id,
            'label' => 'Vantilatör',
            'linkable_type' => ProductCategory::class,
            'linkable_id' => $root->id,
            'url' => $root->url(),
            'position' => 1,
        ]);
        MenuItem::query()->create([
            'menu_id' => $menu->id,
            'parent_id' => $parentItem->id,
            'label' => 'Ayaklı Vantilatör',
            'linkable_type' => ProductCategory::class,
            'linkable_id' => $child->id,
            'url' => $child->url(),
            'position' => 1,
        ]);
        MenuItem::query()->create([
            'menu_id' => $menu->id,
            'label' => 'Blog',
            'url' => '/blog/',
            'position' => 2,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Ürünler', false)
            ->assertSee('Ayaklı Vantilatör', false)
            ->assertSee('/blog/', false)
            ->assertDontSee('>Bağlantı<', false);
    }

    public function test_catalog_fallback_menu_renders_three_category_levels(): void
    {
        $root = ProductCategory::factory()->create(['name' => 'Vantilatör', 'slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create([
            'name' => 'Ayaklı Vantilatör',
            'slug' => 'ayakli-vantilator',
        ]);
        ProductCategory::factory()->childOf($child)->create([
            'name' => '20 inç Ayaklı',
            'slug' => '20-inc-ayakli',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Ayaklı Vantilatör', false)
            ->assertSee('20 inç Ayaklı', false)
            ->assertSee('/urun-kategori/vantilator/ayakli-vantilator/20-inc-ayakli/', false);
    }

    public function test_a_product_question_returns_to_the_product_page(): void
    {
        $product = Product::factory()->create(['slug' => 'soru-urun']);

        $this->from($product->url())
            ->post(route('contact.store'), [
                'product_id' => $product->id,
                'name' => 'Ayşe Yılmaz',
                'phone' => '05551234567',
                'email' => 'ayse@example.com',
                'subject' => 'Ürün danışmanlığı',
                'message' => 'Bu model sessiz mi?',
                'kvkk_accepted' => '1',
            ])
            ->assertRedirect($product->url());

        $this->assertDatabaseHas('contact_inquiries', [
            'email' => 'ayse@example.com',
            'product_id' => $product->id,
        ]);
    }
}
