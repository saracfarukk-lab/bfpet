<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_update_records_field_changes(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create([
            'name' => 'Eski Fan',
            'regular_price' => 100,
            'stock_quantity' => 5,
            'status' => ProductStatus::Draft,
            'type' => ProductType::Simple,
        ]);

        $this->actingAs($user)
            ->put(route('admin.products.update', $product), [
                'name' => 'Yeni Fan',
                'type' => ProductType::Simple->value,
                'status' => ProductStatus::Published->value,
                'regular_price' => 150,
                'tax_rate' => 20,
                'stock_status' => 'instock',
                'catalog_visibility' => 'visible',
                'manage_stock' => '1',
                'stock_quantity' => 8,
                'free_shipping' => '1',
                'show_installments' => '1',
                'bulk_quote_enabled' => '1',
            ])
            ->assertRedirect();

        $log = ActivityLog::query()
            ->where('event', 'product.changed')
            ->where('subject_id', $product->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('form', $log->properties['source'] ?? null);
        $this->assertArrayHasKey('name', $log->properties['changes'] ?? []);
        $this->assertArrayHasKey('regular_price', $log->properties['changes'] ?? []);
        $this->assertArrayHasKey('stock_quantity', $log->properties['changes'] ?? []);
        $this->assertArrayHasKey('status', $log->properties['changes'] ?? []);

        $this->actingAs($user)
            ->get(route('admin.products.history', $product))
            ->assertOk()
            ->assertSee('Ürün geçmişi', false)
            ->assertSee('Normal fiyat', false);
    }
}
