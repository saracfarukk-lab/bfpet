<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->words(3, true));
        $regular = $this->faker->numberBetween(250, 25_000);

        return [
            'type' => ProductType::Simple,
            'status' => ProductStatus::Published,
            'name' => $name,
            'slug' => Str::slug($name).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'sku' => strtoupper($this->faker->unique()->bothify('KG-####??')),
            'short_description' => $this->faker->sentence(),
            'description' => $this->faker->paragraphs(3, true),
            'regular_price' => $regular,
            'sale_price' => null,
            'tax_rate' => 20,
            'manage_stock' => true,
            'stock_quantity' => $this->faker->numberBetween(1, 200),
            'stock_status' => StockStatus::InStock,
            'catalog_visibility' => 'visible',
            'free_shipping' => true,
            'show_installments' => true,
            'bulk_quote_enabled' => true,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state([
            'status' => ProductStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state([
            'stock_quantity' => 0,
            'stock_status' => StockStatus::OutOfStock,
        ]);
    }

    public function onSale(?float $salePrice = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'sale_price' => $salePrice ?? round((float) $attributes['regular_price'] * 0.8, 2),
        ]);
    }

    public function variable(): static
    {
        return $this->state([
            'type' => ProductType::Variable,
            'regular_price' => null,
            'manage_stock' => false,
        ]);
    }

    public function priced(float $price): static
    {
        return $this->state(['regular_price' => $price]);
    }
}
