<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_passes_for_woocommerce_url_shapes_and_legacy_media(): void
    {
        $product = Product::factory()->create(['slug' => 'kosar-ksv-500']);
        Media::factory()->legacy('2025/12/ksv-500.png')->create();

        $this->get($product->url())
            ->assertOk()
            ->assertSee('https://kosargrup.com/urun/kosar-ksv-500/', false);

        $this->artisan('kosar:audit-storefront')->assertSuccessful();
    }

    public function test_audit_fails_when_canonical_host_is_not_the_live_site(): void
    {
        config(['kosar.site.canonical_host' => 'http://localhost:8000']);

        $this->artisan('kosar:audit-storefront')->assertFailed();
    }
}
