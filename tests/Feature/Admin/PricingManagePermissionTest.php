<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingManagePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_price_update_requires_pricing_manage(): void
    {
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::PRODUCTS_VIEW,
            Permissions::PRODUCTS_MANAGE,
        ])->create();

        $product = Product::factory()->create([
            'regular_price' => 100,
            'sale_price' => null,
            'type' => ProductType::Simple,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($editor)
            ->put(route('admin.products.update', $product), $this->payload($product, [
                'regular_price' => 250,
                'sale_price' => 200,
            ]))
            ->assertRedirect();

        $product->refresh();
        $this->assertSame('100.00', (string) $product->regular_price);
        $this->assertNull($product->sale_price);
    }

    public function test_product_price_update_allowed_with_pricing_manage(): void
    {
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::PRODUCTS_VIEW,
            Permissions::PRODUCTS_MANAGE,
            Permissions::PRICING_MANAGE,
        ])->create();

        $product = Product::factory()->create([
            'regular_price' => 100,
            'sale_price' => null,
            'type' => ProductType::Simple,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($editor)
            ->put(route('admin.products.update', $product), $this->payload($product, [
                'regular_price' => 250,
                'sale_price' => 200,
            ]))
            ->assertRedirect();

        $product->refresh();
        $this->assertSame('250.00', (string) $product->regular_price);
        $this->assertSame('200.00', (string) $product->sale_price);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Product $product, array $overrides = []): array
    {
        return array_merge([
            'name' => $product->name,
            'type' => $product->type->value,
            'status' => $product->status->value,
            'regular_price' => $product->regular_price,
            'tax_rate' => 20,
            'stock_status' => $product->stock_status->value,
            'catalog_visibility' => 'visible',
            'manage_stock' => '0',
            'free_shipping' => '1',
            'show_installments' => '1',
            'bulk_quote_enabled' => '1',
        ], $overrides);
    }
}

class ListCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_customers_and_inventory_csv_export(): void
    {
        $user = User::factory()->superAdmin()->create();
        $customer = Customer::factory()->create(['email' => 'export-customer@example.com']);
        Order::factory()->create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Processing,
            'number' => 'KGEXPORT1',
            'grand_total' => 1234,
        ]);
        Product::factory()->create([
            'manage_stock' => true,
            'stock_quantity' => 12,
            'sku' => 'STK-EXPORT-1',
        ]);

        $orders = $this->actingAs($user)->get(route('admin.orders.export'));
        $orders->assertOk();
        $this->assertStringContainsString('KGEXPORT1', $orders->streamedContent());

        $customers = $this->actingAs($user)->get(route('admin.customers.export'));
        $customers->assertOk();
        $this->assertStringContainsString('export-customer@example.com', $customers->streamedContent());

        $stock = $this->actingAs($user)->get(route('admin.inventory.export'));
        $stock->assertOk();
        $this->assertStringContainsString('STK-EXPORT-1', $stock->streamedContent());
    }
}
