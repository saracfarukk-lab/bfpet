<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_create_a_brand_and_a_nested_category(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.brands.store'), ['name' => 'Koşar'])
            ->assertRedirect(route('admin.brands.index'));

        $brand = Brand::query()->where('slug', 'kosar')->first();
        $this->assertNotNull($brand);

        $this->actingAs($user)
            ->post(route('admin.product-categories.store'), [
                'name' => 'Vantilatör',
                'is_visible' => '1',
            ])
            ->assertRedirect(route('admin.product-categories.index'));

        $root = ProductCategory::query()->where('slug', 'vantilator')->first();
        $this->assertSame('vantilator', $root?->path);

        $this->actingAs($user)
            ->post(route('admin.product-categories.store'), [
                'name' => 'Sanayi Tipi',
                'parent_id' => $root->id,
                'is_visible' => '1',
            ]);

        $this->assertSame(
            'vantilator/sanayi-tipi',
            ProductCategory::query()->where('slug', 'sanayi-tipi')->value('path'),
        );
    }

    public function test_a_category_cannot_be_moved_under_its_own_child(): void
    {
        $user = User::factory()->superAdmin()->create();
        $root = ProductCategory::factory()->create(['slug' => 'kok']);
        $child = ProductCategory::factory()->childOf($root)->create(['slug' => 'alt']);

        $this->actingAs($user)
            ->put(route('admin.product-categories.update', $root), [
                'name' => $root->name,
                'slug' => $root->slug,
                'parent_id' => $child->id,
                'is_visible' => '1',
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_a_published_simple_product_requires_a_price(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.products.store'), $this->productPayload([
                'regular_price' => null,
                'status' => ProductStatus::Published->value,
            ]))
            ->assertSessionHasErrors('regular_price');
    }

    public function test_a_manager_can_create_and_update_a_product_with_seo_and_stock_history(): void
    {
        $user = User::factory()->superAdmin()->create();
        $category = ProductCategory::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.products.store'), $this->productPayload([
                'name' => '20 inç Sanayi Vantilatörü',
                'categories' => [$category->id],
                'stock_quantity' => 12,
                'seo' => ['title' => '20 inç vantilatör | Koşar Grup'],
            ]))
            ->assertRedirect();

        $product = Product::query()->where('slug', '20-inc-sanayi-vantilatoru')->first();
        $this->assertNotNull($product);
        $this->assertTrue($product->categories()->whereKey($category->id)->exists());
        $this->assertSame('20 inç vantilatör | Koşar Grup', $product->seo()->title);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity_after' => 12,
            'reason' => 'manual',
        ]);

        $this->actingAs($user)
            ->put(route('admin.products.update', $product), $this->productPayload([
                'name' => $product->name,
                'slug' => $product->slug,
                'stock_quantity' => 8,
                'stock_note' => 'Sayım farkı',
                'categories' => [$category->id],
            ]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity_change' => -4,
            'note' => 'Sayım farkı',
        ]);
    }

    public function test_changing_a_product_slug_warns_about_a_redirect(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['slug' => 'eski-urun']);

        $this->actingAs($user)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->productPayload([
                'name' => $product->name,
                'slug' => 'yeni-urun',
            ]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, '301'));
    }

    public function test_a_sales_user_cannot_manage_products(): void
    {
        $user = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::PRODUCTS_VIEW,
        ])->create();

        $this->actingAs($user)
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('admin.products.create'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Ürün',
            'type' => ProductType::Simple->value,
            'status' => ProductStatus::Published->value,
            'regular_price' => 2500,
            'tax_rate' => 20,
            'stock_status' => 'instock',
            'catalog_visibility' => 'visible',
            'manage_stock' => '1',
            'stock_quantity' => 5,
            'free_shipping' => '1',
            'show_installments' => '1',
            'bulk_quote_enabled' => '1',
        ], $overrides);
    }
}
