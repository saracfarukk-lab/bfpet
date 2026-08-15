<?php

declare(strict_types=1);

namespace Tests\Feature\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkakceFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_requires_a_valid_token(): void
    {
        config(['kosar.marketplaces.akakce_feed_token' => 'feed-secret-token']);

        $this->get('/feeds/akakce.xml')->assertNotFound();
        $this->get('/feeds/akakce.xml?token=wrong')->assertNotFound();
    }

    public function test_valid_token_returns_mapped_products_as_xml(): void
    {
        config(['kosar.marketplaces.akakce_feed_token' => 'feed-secret-token']);

        $product = Product::factory()->priced(1999)->create(['sku' => 'KSV-AKC', 'name' => 'Akakçe Test Ürün']);
        MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Akakce,
        ]);

        $this->get('/feeds/akakce.xml?token=feed-secret-token')
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee('KSV-AKC', false)
            ->assertSee('Akakçe Test Ürün', false)
            ->assertSee('/urun/'.$product->slug.'/', false)
            ->assertDontSee('feed-secret-token', false);
    }

    public function test_account_feed_token_overrides_config(): void
    {
        config(['kosar.marketplaces.akakce_feed_token' => 'config-token']);
        MarketplaceAccount::query()->create([
            'marketplace' => Marketplace::Akakce,
            'label' => 'Akakçe',
            'credentials' => ['feed_token' => 'account-token'],
        ]);

        $this->get('/feeds/akakce.xml?token=config-token')->assertNotFound();
        $this->get('/feeds/akakce.xml?token=account-token')->assertOk();
    }
}
