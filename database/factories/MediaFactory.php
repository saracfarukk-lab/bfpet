<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    public function definition(): array
    {
        $filename = Str::slug($this->faker->words(3, true)).'.jpg';
        $relative = now()->format('Y/m').'/'.$filename;

        return [
            'disk' => 'media',
            'path' => $relative,
            'legacy_path' => null,
            'filename' => $filename,
            'mime_type' => 'image/jpeg',
            'size' => $this->faker->numberBetween(20_000, 900_000),
            'width' => 1200,
            'height' => 1200,
            'alt' => $this->faker->sentence(4),
            'title' => $this->faker->sentence(3),
        ];
    }

    /**
     * Eski WordPress medyasi: /wp-content/uploads/... adresinden sunulur.
     */
    public function legacy(?string $relativePath = null): static
    {
        return $this->state(function (array $attributes) use ($relativePath): array {
            $relative = $relativePath ?? now()->format('Y/m').'/'.$attributes['filename'];

            return [
                'legacy_path' => $relative,
                'path' => 'wp-content/uploads/'.$relative,
            ];
        });
    }
}
