<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDuplicateTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_duplicated_as_draft(): void
    {
        $user = User::factory()->superAdmin()->create();
        $category = ProductCategory::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Orijinal Fan',
            'sku' => 'FAN-100',
            'status' => ProductStatus::Published,
            'stock_quantity' => 12,
        ]);
        $product->categories()->attach($category->id);

        $this->actingAs($user)
            ->post(route('admin.products.duplicate', $product))
            ->assertRedirect();

        $copy = Product::query()->where('name', 'Orijinal Fan (Kopya)')->first();
        $this->assertNotNull($copy);
        $this->assertSame(ProductStatus::Draft, $copy->status);
        $this->assertSame(0, (int) $copy->stock_quantity);
        $this->assertSame('FAN-100-K', $copy->sku);
        $this->assertNotSame($product->slug, $copy->slug);
        $this->assertTrue($copy->categories->contains($category));
    }
}
