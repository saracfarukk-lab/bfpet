<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->words(3, true));

        return [
            'parent_id' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'content' => $this->faker->paragraphs(4, true),
            'excerpt' => $this->faker->sentence(),
            'template' => 'default',
            'status' => ContentStatus::Published,
            'position' => 0,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state([
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);
    }
}
