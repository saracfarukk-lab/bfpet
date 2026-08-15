<?php

declare(strict_types=1);

namespace Tests\Feature\Marketplace;

use App\Enums\Marketplace;
use App\Enums\SyncStatus;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceCategoryAttribute;
use App\Models\MarketplaceCategoryMap;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Marketplace\MarketplaceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_trendyol_push_stays_pending_until_the_job_resolves(): void
    {
        Http::fake();
        $row = $this->mapped(Marketplace::Trendyol);

        $pushed = app(MarketplaceSyncService::class)->push($row);

        $this->assertSame(SyncStatus::Pending, $pushed->status);
        $this->assertNotNull($pushed->remote_reference);
        $this->assertTrue(str_starts_with((string) $pushed->remote_reference, 'dry-run-batch-'));
        Http::assertNothingSent();

        $resolved = app(MarketplaceSyncService::class)->resolvePending();

        $this->assertSame(1, $resolved);
        $this->assertSame(SyncStatus::Sent, $row->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_n11_push_is_marked_sent_immediately(): void
    {
        Http::fake();
        $row = $this->mapped(Marketplace::N11);

        $pushed = app(MarketplaceSyncService::class)->push($row);

        $this->assertSame(SyncStatus::Sent, $pushed->status);
        Http::assertNothingSent();
    }

    public function test_akakce_product_api_is_skipped(): void
    {
        Http::fake();
        $row = $this->mapped(Marketplace::Akakce);

        $pushed = app(MarketplaceSyncService::class)->push($row);

        $this->assertSame(SyncStatus::Skipped, $pushed->status);
        $this->assertStringContainsString('XML feed', (string) $pushed->error_message);
        Http::assertNothingSent();
    }

    public function test_missing_required_attributes_skip_the_push(): void
    {
        Http::fake();
        $row = $this->mapped(Marketplace::Trendyol);

        MarketplaceCategoryAttribute::query()->create([
            'marketplace' => Marketplace::Trendyol,
            'remote_category_id' => 'cat-1',
            'attribute_remote_id' => 'color',
            'attribute_name' => 'Renk',
            'is_required' => true,
        ]);

        $pushed = app(MarketplaceSyncService::class)->push($row);

        $this->assertSame(SyncStatus::Skipped, $pushed->status);
        $this->assertStringContainsString('Renk', (string) $pushed->error_message);
        Http::assertNothingSent();
    }

    public function test_price_stock_command_is_a_dry_run(): void
    {
        Http::fake();
        $row = $this->mapped(Marketplace::N11);
        app(MarketplaceSyncService::class)->push($row);

        $this->artisan('kosar:sync-marketplace-price-stock')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertNotNull($row->account?->fresh()->last_price_stock_sync_at);
    }

    public function test_resolve_command_processes_pending_jobs(): void
    {
        Http::fake();
        $row = $this->mapped(Marketplace::Trendyol);
        app(MarketplaceSyncService::class)->push($row);

        $this->artisan('kosar:resolve-marketplace-jobs')->assertSuccessful();
        $this->assertSame(SyncStatus::Sent, $row->fresh()->status);
        Http::assertNothingSent();
    }

    private function mapped(Marketplace $marketplace): MarketplaceProduct
    {
        MarketplaceAccount::query()->create([
            'marketplace' => $marketplace,
            'label' => $marketplace->label(),
            'is_active' => true,
            'price_markup' => $marketplace === Marketplace::Trendyol ? 12 : 0,
            'price_markup_type' => 'percent',
            'sync_price_stock' => true,
            'sync_orders' => true,
        ]);

        $category = ProductCategory::factory()->create();
        $product = Product::factory()->priced(5733.93)->create(['stock_quantity' => 10]);
        $product->categories()->attach($category);

        MarketplaceCategoryMap::query()->create([
            'product_category_id' => $category->id,
            'marketplace' => $marketplace,
            'remote_id' => 'cat-1',
            'remote_name' => 'Vantilatör',
        ]);

        return app(MarketplaceSyncService::class)->mapProduct($product, $marketplace);
    }
}
