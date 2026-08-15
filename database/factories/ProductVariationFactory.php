<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StockStatus;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariation>
 */
class ProductVariationFactory extends Factory
{
    protected $model = ProductVariation::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->variable(),
            'sku' => strtoupper($this->faker->unique()->bothify('KGV-####??')),
            'attribute_values' => ['pa_renk' => $this->faker->randomElement(['beyaz', 'siyah', 'gri'])],
            'regular_price' => $this->faker->numberBetween(250, 25_000),
            'manage_stock' => true,
            'stock_quantity' => $this->faker->numberBetween(1, 100),
            'stock_status' => StockStatus::InStock,
            'is_active' => true,
            'position' => 0,
        ];
    }
}
