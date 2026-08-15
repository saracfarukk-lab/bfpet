<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attribute>
 */
class AttributeFactory extends Factory
{
    protected $model = Attribute::class;

    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->word());
        $slug = Str::slug($name).'-'.$this->faker->unique()->numberBetween(1, 99999);

        return [
            'name' => $name,
            'slug' => $slug,
            'legacy_taxonomy' => 'pa_'.$slug,
            'type' => 'select',
            'position' => 0,
        ];
    }
}
