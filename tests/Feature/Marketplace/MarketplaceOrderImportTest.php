<?php

declare(strict_types=1);

namespace Tests\Feature\Marketplace;

use App\Enums\Marketplace;
use App\Enums\OrderStatus;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceOrder;
use App\Models\Order;
use App\Models\Product;
use App\Services\Marketplace\MarketplaceOrderImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceOrderImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_remote_orders_are_imported_once_by_marketplace_and_id(): void
    {
        Http::fake();
        $product = Product::factory()->create(['sku' => 'KSV-500', 'stock_quantity' => 10]);
        $payload = $this->payload($product, 2, 5000);

        $importer = app(MarketplaceOrderImporter::class);
        $first = $importer->ingest(Marketplace::Trendyol, 'TY-1001', $payload);
        $second = $importer->ingest(Marketplace::Trendyol, 'TY-1001', $payload);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, MarketplaceOrder::query()->count());
        $this->assertSame(1, Order::query()->count());
        $this->assertSame('marketplace', $first->order?->created_via);
        $this->assertSame(OrderStatus::Processing, $first->order?->status);
        $this->assertSame(8, (int) $product->fresh()->stock_quantity);
        Http::assertNothingSent();
    }

    public function test_the_same_remote_id_can_exist_on_another_marketplace(): void
    {
        Http::fake();
        $product = Product::factory()->create(['sku' => 'KSV-500', 'stock_quantity' => 10]);
        $payload = $this->payload($product, 1, 2500);

        app(MarketplaceOrderImporter::class)->ingest(Marketplace::Trendyol, '1001', $payload);
        app(MarketplaceOrderImporter::class)->ingest(Marketplace::N11, '1001', $payload);

        $this->assertSame(2, MarketplaceOrder::query()->count());
        $this->assertSame(2, Order::query()->count());
        $this->assertSame(8, (int) $product->fresh()->stock_quantity);
    }

    public function test_fetch_command_does_not_call_live_http(): void
    {
        Http::fake();
        MarketplaceAccount::query()->create([
            'marketplace' => Marketplace::Trendyol,
            'label' => 'Trendyol',
            'is_active' => true,
            'sync_orders' => true,
        ]);

        $this->artisan('kosar:fetch-marketplace-orders')->assertSuccessful();
        Http::assertNothingSent();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Product $product, int $qty, float $total): array
    {
        return [
            'id' => 'TY-1001',
            'customer_name' => 'Ayşe Yılmaz',
            'city' => 'İstanbul',
            'district' => 'Kadıköy',
            'address' => 'Test cad. 1',
            'total' => $total,
            'items' => [[
                'sku' => $product->sku,
                'name' => $product->name,
                'quantity' => $qty,
                'total' => $total,
            ]],
        ];
    }
}
