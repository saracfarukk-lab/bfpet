<?php

declare(strict_types=1);

namespace Tests\Feature\DataModel;

use App\Enums\StockStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_path_is_derived_from_the_tree(): void
    {
        $root = ProductCategory::factory()->create(['slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create(['slug' => 'sanayi-tipi-vantilator']);

        $this->assertSame('vantilator', $root->path);
        $this->assertSame(0, $root->depth);
        $this->assertSame('vantilator/sanayi-tipi-vantilator', $child->path);
        $this->assertSame(1, $child->depth);
    }

    public function test_category_url_matches_the_woocommerce_structure(): void
    {
        $root = ProductCategory::factory()->create(['slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create(['slug' => 'aspirator']);

        $this->assertSame('/urun-kategori/vantilator/', $root->url());
        $this->assertSame('/urun-kategori/vantilator/aspirator/', $child->url());
    }

    public function test_renaming_a_parent_slug_rewrites_the_whole_subtree(): void
    {
        $root = ProductCategory::factory()->create(['slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create(['slug' => 'aspirator']);
        $grandchild = ProductCategory::factory()->childOf($child)->create(['slug' => 'duvar-tipi']);

        $root->update(['slug' => 'fan']);

        $this->assertSame('fan/aspirator', $child->fresh()->path);
        $this->assertSame('fan/aspirator/duvar-tipi', $grandchild->fresh()->path);
    }

    public function test_ancestors_and_self_returns_the_breadcrumb_chain(): void
    {
        $root = ProductCategory::factory()->create(['slug' => 'vantilator']);
        $child = ProductCategory::factory()->childOf($root)->create(['slug' => 'aspirator']);
        $grandchild = ProductCategory::factory()->childOf($child)->create(['slug' => 'duvar-tipi']);

        $this->assertSame(
            ['vantilator', 'aspirator', 'duvar-tipi'],
            $grandchild->ancestorsAndSelf()->pluck('slug')->all(),
        );
    }

    public function test_category_heading_falls_back_to_the_name(): void
    {
        $withHeading = ProductCategory::factory()->create(['name' => 'Aspiratör', 'heading' => 'Sanayi Aspiratörleri']);
        $withoutHeading = ProductCategory::factory()->create(['name' => 'Vantilatör', 'heading' => null]);

        $this->assertSame('Sanayi Aspiratörleri', $withHeading->displayHeading());
        $this->assertSame('Vantilatör', $withoutHeading->displayHeading());
    }

    public function test_product_url_matches_the_woocommerce_structure(): void
    {
        $product = Product::factory()->create(['slug' => '20-inc-sanayi-vantilatoru']);

        $this->assertSame('/urun/20-inc-sanayi-vantilatoru/', $product->url());
    }

    public function test_sale_price_only_applies_inside_its_window(): void
    {
        $product = Product::factory()->priced(1000)->onSale(800)->create([
            'sale_starts_at' => now()->addDay(),
        ]);

        $this->assertFalse($product->isOnSale());
        $this->assertSame('1000.00', $product->effectivePrice());

        $product->update(['sale_starts_at' => now()->subDay(), 'sale_ends_at' => now()->addDay()]);

        $this->assertTrue($product->isOnSale());
        $this->assertSame('800.00', $product->effectivePrice());
        $this->assertSame(20, $product->discountPercentage());
    }

    public function test_an_expired_sale_falls_back_to_the_regular_price(): void
    {
        $product = Product::factory()->priced(1000)->onSale(800)->create([
            'sale_ends_at' => now()->subHour(),
        ]);

        $this->assertFalse($product->isOnSale());
        $this->assertNull($product->discountPercentage());
    }

    public function test_sale_scopes_separate_active_scheduled_and_expired_windows(): void
    {
        $active = Product::factory()->priced(1000)->onSale(800)->create([
            'name' => 'Aktif kampanya',
            'sale_starts_at' => now()->subDay(),
            'sale_ends_at' => now()->addDay(),
        ]);
        $scheduled = Product::factory()->priced(1000)->onSale(700)->create([
            'name' => 'Zamanlanmış kampanya',
            'sale_starts_at' => now()->addDay(),
        ]);
        $expired = Product::factory()->priced(1000)->onSale(600)->create([
            'name' => 'Bitmiş kampanya',
            'sale_ends_at' => now()->subHour(),
        ]);

        $this->assertTrue(Product::query()->onSale()->whereKey($active)->exists());
        $this->assertFalse(Product::query()->onSale()->whereKey($scheduled)->exists());
        $this->assertFalse(Product::query()->onSale()->whereKey($expired)->exists());
        $this->assertTrue(Product::query()->scheduledSale()->whereKey($scheduled)->exists());
        $this->assertTrue(Product::query()->expiredSale()->whereKey($expired)->exists());
    }

    /**
     * Peşin fiyatına taksit: 1500 TL altı yok, 1501+ -> 3 (faizli 6/9 yalnızca tabloda).
     */
    public function test_installment_tiers_follow_the_legacy_thresholds(): void
    {
        $this->assertNull(Product::factory()->priced(1400)->create()->installmentCount());
        $this->assertNull(Product::factory()->priced(1500)->create()->installmentCount());
        $this->assertSame(3, Product::factory()->priced(1501)->create()->installmentCount());
        $this->assertSame(3, Product::factory()->priced(5000)->create()->installmentCount());
        $this->assertSame(3, Product::factory()->priced(5001)->create()->installmentCount());
    }

    public function test_installments_can_be_disabled_per_product(): void
    {
        $product = Product::factory()->priced(9000)->create(['show_installments' => false]);

        $this->assertNull($product->installmentCount());
    }

    public function test_out_of_stock_products_are_not_purchasable_without_backorders(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->assertFalse($product->isPurchasable());

        $product->update(['allow_backorders' => true]);

        $this->assertTrue($product->fresh()->isPurchasable());
    }

    public function test_variable_products_are_purchasable_from_active_variations(): void
    {
        $product = Product::factory()->variable()->create();
        ProductVariation::factory()->create([
            'product_id' => $product->id,
            'regular_price' => 3200,
            'manage_stock' => true,
            'stock_quantity' => 3,
            'stock_status' => StockStatus::InStock,
        ]);

        $this->assertTrue($product->fresh()->isPurchasable());
        $this->assertSame(3200.0, $product->fresh()->catalogPrice());
    }

    public function test_draft_products_are_excluded_from_catalog_queries(): void
    {
        Product::factory()->count(2)->create();
        Product::factory()->draft()->create();
        Product::factory()->create(['catalog_visibility' => 'hidden']);

        $this->assertSame(2, Product::query()->visibleInCatalog()->count());
    }

    public function test_media_can_be_attached_by_role(): void
    {
        $product = Product::factory()->create();
        $featured = Media::factory()->create();
        $gallery = Media::factory()->count(2)->create();

        $product->attachMedia($featured, Product::MEDIA_FEATURED);
        $gallery->each(fn (Media $media, int $index) => $product->attachMedia($media, Product::MEDIA_GALLERY, $index));

        $product->load('media');

        $this->assertSame($featured->id, $product->featuredImage()?->id);
        $this->assertCount(2, $product->gallery());
    }

    public function test_legacy_media_keeps_its_original_public_url(): void
    {
        $media = Media::factory()->legacy('2024/05/vantilator.jpg')->create();

        $this->assertSame('/wp-content/uploads/2024/05/vantilator.jpg', $media->url());
    }

    public function test_variable_products_expose_their_variations_and_brand(): void
    {
        $brand = Brand::factory()->create();
        $product = Product::factory()->variable()->create(['brand_id' => $brand->id]);
        ProductVariation::factory()->count(3)->create(['product_id' => $product->id]);

        $product->load(['variations', 'brand']);

        $this->assertCount(3, $product->variations);
        $this->assertSame($brand->id, $product->brand?->id);
    }

    public function test_product_attributes_link_to_global_attribute_values(): void
    {
        $product = Product::factory()->create();
        $attribute = Attribute::factory()->create(['name' => 'Renk', 'legacy_taxonomy' => 'pa_renk']);
        $values = AttributeValue::factory()->count(2)->create(['attribute_id' => $attribute->id]);

        $productAttribute = ProductAttribute::query()->create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $productAttribute->values()->sync($values->pluck('id'));

        $this->assertSame('Renk', $productAttribute->fresh()->displayName());
        $this->assertCount(2, $productAttribute->fresh()->values);
    }

    public function test_product_attributes_support_custom_values_without_a_taxonomy(): void
    {
        $product = Product::factory()->create();

        $productAttribute = ProductAttribute::query()->create([
            'product_id' => $product->id,
            'custom_name' => 'Güç',
            'custom_values' => ['550 W'],
        ]);

        $this->assertSame('Güç', $productAttribute->displayName());
        $this->assertSame(['550 W'], $productAttribute->displayValues());
    }
}
