<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Services\Seo\StorefrontCrawler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCrawlerTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_product_pages_have_one_h1_and_live_canonical(): void
    {
        Product::factory()->priced(1800)->create(['slug' => 'kosar-ksv-500']);

        $rows = app(StorefrontCrawler::class)->crawl();
        $product = collect($rows)->firstWhere('path', '/urun/kosar-ksv-500/');
        $home = collect($rows)->firstWhere('path', '/');

        $this->assertNotNull($home);
        $this->assertSame([], $home['issues']);
        $this->assertNotNull($product);
        $this->assertSame(200, $product['status']);
        $this->assertSame(1, $product['h1']);
        $this->assertTrue($product['canonical_ok']);
        $this->assertSame([], $product['issues']);
    }

    public function test_active_redirect_sources_are_not_crawled_as_200_pages(): void
    {
        Page::factory()->create(['slug' => 'eski-hub-sayfa', 'title' => 'Eski hub']);
        Redirect::query()->create([
            'source_path' => '/eski-hub-sayfa/',
            'target_path' => '/urun-kategori/vantilator/',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $paths = collect(app(StorefrontCrawler::class)->crawl())->pluck('path');

        $this->assertFalse($paths->contains('/eski-hub-sayfa/'));
        $this->assertFalse($paths->contains('/sanayi-tipi-vantilator/'));
    }
}
