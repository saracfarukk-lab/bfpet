<?php

declare(strict_types=1);

namespace Tests\Feature\DataModel;

use App\Enums\DispatchStatus;
use App\Enums\Marketplace;
use App\Enums\SyncStatus;
use App\Models\CommonPanelDispatch;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceCategoryAttribute;
use App\Models\MarketplaceProduct;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrationModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_credentials_are_stored_encrypted(): void
    {
        $account = MarketplaceAccount::query()->create([
            'marketplace' => Marketplace::Trendyol,
            'label' => 'Trendyol Mağaza',
            'credentials' => ['api_key' => 'secret-key-1234', 'api_secret' => 'super-secret'],
        ]);

        $stored = (string) DB::table('marketplace_accounts')->where('id', $account->id)->value('credentials');

        $this->assertStringNotContainsString('secret-key-1234', $stored);
        $this->assertSame('secret-key-1234', $account->fresh()->credential('api_key'));
    }

    public function test_credentials_never_appear_in_serialized_output(): void
    {
        $account = MarketplaceAccount::query()->create([
            'marketplace' => Marketplace::Hepsiburada,
            'label' => 'Hepsiburada',
            'credentials' => ['api_key' => 'secret-key-1234'],
        ]);

        $this->assertArrayNotHasKey('credentials', $account->toArray());
        $this->assertStringNotContainsString('secret-key-1234', $account->toJson());
    }

    public function test_credentials_are_masked_for_display(): void
    {
        $account = new MarketplaceAccount(['credentials' => ['api_key' => 'abcdefgh1234']]);

        $this->assertSame('••••••••1234', $account->maskedCredential('api_key'));
        $this->assertNull($account->maskedCredential('missing'));
    }

    public function test_an_account_reports_missing_credentials(): void
    {
        $account = new MarketplaceAccount(['credentials' => ['api_key' => 'abc', 'api_secret' => '']]);

        $this->assertTrue($account->hasCredentials('api_key'));
        $this->assertFalse($account->hasCredentials('api_key', 'api_secret'));
    }

    public function test_only_one_account_per_marketplace_is_allowed(): void
    {
        MarketplaceAccount::query()->create(['marketplace' => Marketplace::N11, 'label' => 'N11']);

        $this->expectException(QueryException::class);

        MarketplaceAccount::query()->create(['marketplace' => Marketplace::N11, 'label' => 'N11 İkinci']);
    }

    /**
     * Akakce yalnizca XML feed ile beslenir; urun/siparis API'si yoktur.
     */
    public function test_marketplace_capabilities_match_the_provider_reality(): void
    {
        $this->assertFalse(Marketplace::Akakce->supportsProductApi());
        $this->assertFalse(Marketplace::Akakce->supportsOrderApi());
        $this->assertTrue(Marketplace::Trendyol->usesAsyncProductCreate());
        $this->assertFalse(Marketplace::N11->usesAsyncProductCreate());
        $this->assertNotContains(Marketplace::Akakce, Marketplace::withProductApi());
    }

    public function test_a_product_can_only_be_mapped_once_per_marketplace(): void
    {
        $product = Product::factory()->create();

        MarketplaceProduct::query()->create(['product_id' => $product->id, 'marketplace' => Marketplace::Trendyol]);

        $this->expectException(QueryException::class);

        MarketplaceProduct::query()->create(['product_id' => $product->id, 'marketplace' => Marketplace::Trendyol]);
    }

    public function test_pending_and_failed_marketplace_products_are_picked_up_again(): void
    {
        $product = Product::factory()->create();

        $pending = MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Trendyol,
            'status' => SyncStatus::Pending,
        ]);
        MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Hepsiburada,
            'status' => SyncStatus::Sent,
        ]);
        MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Pazarama,
            'status' => SyncStatus::Error,
            'next_retry_at' => now()->addHour(),
        ]);

        $this->assertSame(
            [$pending->id],
            MarketplaceProduct::query()->awaitingResolution()->pluck('id')->all(),
        );
    }

    public function test_required_category_attributes_can_be_listed(): void
    {
        MarketplaceCategoryAttribute::query()->create([
            'marketplace' => Marketplace::Trendyol,
            'remote_category_id' => '1234',
            'attribute_remote_id' => '10',
            'attribute_name' => 'Renk',
            'is_required' => true,
            'value_remote_id' => '99',
        ]);
        MarketplaceCategoryAttribute::query()->create([
            'marketplace' => Marketplace::Trendyol,
            'remote_category_id' => '1234',
            'attribute_remote_id' => '11',
            'attribute_name' => 'Garanti Süresi',
        ]);

        $required = MarketplaceCategoryAttribute::query()->required()->get();

        $this->assertCount(1, $required);
        $this->assertTrue($required->first()?->hasDefaultValue());
    }

    public function test_common_panel_dispatch_is_unique_per_order(): void
    {
        $order = Order::factory()->create();

        CommonPanelDispatch::query()->create(['order_id' => $order->id]);

        $this->expectException(QueryException::class);

        CommonPanelDispatch::query()->create(['order_id' => $order->id]);
    }

    public function test_dispatch_retries_use_exponential_backoff_and_stop_at_the_limit(): void
    {
        $this->freezeTime();

        $dispatch = new CommonPanelDispatch(['attempts' => 1]);

        $dispatch->scheduleRetry();
        $this->assertSame(now()->addMinutes(2)->toDateTimeString(), $dispatch->next_attempt_at->toDateTimeString());

        $dispatch->attempts = 4;
        $dispatch->scheduleRetry();
        $this->assertSame(now()->addMinutes(16)->toDateTimeString(), $dispatch->next_attempt_at->toDateTimeString());

        // Ust sinir: bekleme suresi 16 dakikayi asmaz.
        $dispatch->attempts = 10;
        $dispatch->scheduleRetry();
        $this->assertSame(now()->addMinutes(16)->toDateTimeString(), $dispatch->next_attempt_at->toDateTimeString());

        $this->assertTrue((new CommonPanelDispatch(['attempts' => 4]))->canRetry());
        $this->assertFalse((new CommonPanelDispatch(['attempts' => 5]))->canRetry());
    }

    public function test_only_due_dispatches_are_queued(): void
    {
        $due = CommonPanelDispatch::query()->create(['order_id' => Order::factory()->create()->id]);
        CommonPanelDispatch::query()->create([
            'order_id' => Order::factory()->create()->id,
            'next_attempt_at' => now()->addHour(),
        ]);
        CommonPanelDispatch::query()->create([
            'order_id' => Order::factory()->create()->id,
            'status' => DispatchStatus::Sent,
        ]);

        $this->assertSame([$due->id], CommonPanelDispatch::query()->due()->pluck('id')->all());
    }
}
