<?php

declare(strict_types=1);

namespace Tests\Feature\Marketplace;

use App\Enums\Marketplace;
use App\Enums\SyncStatus;
use App\Models\Brand;
use App\Models\IntegrationLog;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceBrandMap;
use App\Models\MarketplaceCategoryAttribute;
use App\Models\MarketplaceCategoryMap;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\Marketplace\ProductReadinessChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceDeepUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_page_scores_published_products(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create([
            'barcode' => null,
            'brand_id' => null,
            'weight' => null,
            'length' => null,
            'width' => null,
            'height' => null,
        ]);

        $this->actingAs($user)
            ->get(route('admin.marketplace.readiness'))
            ->assertOk()
            ->assertSee($product->sku, false)
            ->assertSee('Barkod', false);

        $evaluation = app(ProductReadinessChecker::class)->evaluate($product);
        $this->assertFalse($evaluation['ready']);
        $this->assertLessThan(100, $evaluation['score']);
    }

    public function test_connection_test_writes_integration_log_in_dry_run(): void
    {
        Http::fake();
        $user = User::factory()->superAdmin()->create();
        MarketplaceAccount::ensureCatalog();
        $account = MarketplaceAccount::query()->where('marketplace', Marketplace::Trendyol)->firstOrFail();
        $account->update([
            'credentials' => [
                'supplier_id' => '1',
                'api_key' => 'key',
                'api_secret' => 'secret',
            ],
        ]);

        $this->actingAs($user)
            ->post(route('admin.marketplace.test', $account))
            ->assertRedirect();

        $this->assertDatabaseHas('integration_logs', [
            'channel' => Marketplace::Trendyol->value,
            'action' => 'connection.test',
        ]);
        Http::assertNothingSent();
    }

    public function test_logistics_csv_updates_barcode_and_dimensions(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['sku' => 'KG-CSV-01', 'barcode' => null]);

        $csv = "sku;barcode;weight;width;height;length\nKG-CSV-01;8690001112223;1,5;10;20;30\n";
        $file = UploadedFile::fake()->createWithContent('lojistik.csv', $csv);

        $this->actingAs($user)
            ->post(route('admin.marketplace.logistics.import'), ['csv_file' => $file])
            ->assertRedirect();

        $product->refresh();
        $this->assertSame('8690001112223', $product->barcode);
        $this->assertEquals(1.5, (float) $product->weight);
        $this->assertEquals(10.0, (float) $product->width);
    }

    public function test_mapping_export_import_roundtrip(): void
    {
        $user = User::factory()->superAdmin()->create();
        $category = ProductCategory::factory()->create();
        $brand = Brand::factory()->create();

        MarketplaceCategoryMap::query()->create([
            'product_category_id' => $category->id,
            'marketplace' => Marketplace::N11,
            'remote_id' => 'cat-9',
            'remote_name' => 'Pompa',
        ]);
        MarketplaceBrandMap::query()->create([
            'brand_id' => $brand->id,
            'marketplace' => Marketplace::N11,
            'remote_id' => 'br-1',
            'remote_name' => 'Koşar',
        ]);
        MarketplaceCategoryAttribute::query()->create([
            'marketplace' => Marketplace::N11,
            'remote_category_id' => 'cat-9',
            'attribute_remote_id' => 'attr-1',
            'attribute_name' => 'Renk',
            'is_required' => true,
        ]);

        $export = $this->actingAs($user)
            ->get(route('admin.marketplace.mappings.export'))
            ->assertOk();

        MarketplaceCategoryMap::query()->delete();
        MarketplaceBrandMap::query()->delete();
        MarketplaceCategoryAttribute::query()->delete();

        $file = UploadedFile::fake()->createWithContent('maps.json', $export->streamedContent());

        $this->actingAs($user)
            ->post(route('admin.marketplace.mappings.import'), ['json_file' => $file])
            ->assertRedirect();

        $this->assertSame(1, MarketplaceCategoryMap::query()->count());
        $this->assertSame(1, MarketplaceBrandMap::query()->count());
        $this->assertSame(1, MarketplaceCategoryAttribute::query()->count());
    }

    public function test_attribute_page_and_retry_listing(): void
    {
        Http::fake();
        $user = User::factory()->superAdmin()->create();
        MarketplaceAccount::ensureCatalog();

        $this->actingAs($user)
            ->post(route('admin.marketplace.attributes.store'), [
                'marketplace' => Marketplace::Trendyol->value,
                'remote_category_id' => '100',
                'attribute_remote_id' => 'a1',
                'attribute_name' => 'Materyal',
                'is_required' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('admin.marketplace.attributes'))
            ->assertOk()
            ->assertSee('Materyal', false);

        $product = Product::factory()->create();
        $row = MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Trendyol,
            'status' => SyncStatus::Error,
            'error_message' => 'timeout',
            'retry_count' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('admin.marketplace.products.retry', $row))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('admin.marketplace.logs'))
            ->assertOk();

        $this->assertTrue(IntegrationLog::query()->where('channel', Marketplace::Trendyol->value)->exists());
    }
}
