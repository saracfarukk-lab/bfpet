<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductCategory>
 */
class ProductCategoryFactory extends Factory
{
    protected $model = ProductCategory::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'parent_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'description' => $this->faker->sentence(),
            'long_description' => null,
            'heading' => null,
            'position' => 0,
            'is_visible' => true,
        ];
    }

    public function childOf(ProductCategory $parent): static
    {
        return $this->state(['parent_id' => $parent->id]);
    }

    public function hidden(): static
    {
        return $this->state(['is_visible' => false]);
    }
}
