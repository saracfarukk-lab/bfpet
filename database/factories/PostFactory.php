<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->words(5, true));

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'excerpt' => $this->faker->sentence(),
            'content' => $this->faker->paragraphs(6, true),
            'status' => ContentStatus::Published,
            'author_name' => config('kosar.site.organization_name'),
            'published_at' => now()->subDays($this->faker->numberBetween(1, 400)),
        ];
    }

    public function draft(): static
    {
        return $this->state([
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state([
            'status' => ContentStatus::Published,
            'published_at' => now()->addDays(3),
        ]);
    }
}
