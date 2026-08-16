<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_import_creates_and_updates_products(): void
    {
        Storage::fake('local');
        $user = User::factory()->superAdmin()->create();
        $brand = Brand::factory()->create(['name' => 'Koşar Marka', 'slug' => 'kosar-marka']);
        $category = ProductCategory::factory()->create(['name' => 'Vantilatör', 'slug' => 'vantilator']);
        $existing = Product::factory()->create([
            'sku' => 'UPD-100',
            'name' => 'Eski Ad',
            'regular_price' => 100,
            'stock_quantity' => 1,
            'status' => ProductStatus::Draft,
        ]);

        $csv = implode("\n", [
            'sku,name,status,brand,categories,regular_price,stock_quantity',
            'UPD-100,Güncellenen Ürün,published,Koşar Marka,Vantilatör,250.50,8',
            'NEW-200,Yeni Fan,draft,Koşar Marka,vantilator,199.00,3',
        ]);

        $file = UploadedFile::fake()->createWithContent('urunler.csv', $csv);

        $this->actingAs($user)
            ->post(route('admin.products.import.store'), [
                'csv' => $file,
                'confirm' => '1',
            ])
            ->assertRedirect(route('admin.products.import'))
            ->assertSessionHas('status');

        $existing->refresh();
        $this->assertSame('Güncellenen Ürün', $existing->name);
        $this->assertSame(ProductStatus::Published, $existing->status);
        $this->assertSame('250.50', (string) $existing->regular_price);
        $this->assertSame(8, (int) $existing->stock_quantity);
        $this->assertSame($brand->id, $existing->brand_id);
        $this->assertTrue($existing->categories->contains($category));

        $created = Product::query()->where('sku', 'NEW-200')->first();
        $this->assertNotNull($created);
        $this->assertSame('Yeni Fan', $created->name);
        $this->assertSame(ProductStatus::Draft, $created->status);
        $this->assertTrue($created->categories->contains($category));
    }

    public function test_import_template_downloads(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.products.import.template'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }
}
