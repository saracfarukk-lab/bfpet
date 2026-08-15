<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * @mixin Model
 */
trait HasMedia
{
    public const MEDIA_FEATURED = 'featured';

    public const MEDIA_GALLERY = 'gallery';

    /**
     * @return MorphToMany<Media, $this>
     */
    public function media(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable')
            ->withPivot(['role', 'position'])
            ->orderBy('mediables.position');
    }

    public function featuredImage(): ?Media
    {
        return $this->mediaByRole(self::MEDIA_FEATURED)->first();
    }

    /**
     * @return Collection<int, Media>
     */
    public function gallery(): Collection
    {
        return $this->mediaByRole(self::MEDIA_GALLERY);
    }

    /**
     * @return Collection<int, Media>
     */
    public function mediaByRole(string $role): Collection
    {
        return $this->media
            ->filter(fn (Media $media): bool => $media->pivot->role === $role)
            ->values();
    }

    public function attachMedia(Media $media, string $role = self::MEDIA_GALLERY, int $position = 0): void
    {
        $this->media()->syncWithoutDetaching([
            $media->getKey() => ['role' => $role, 'position' => $position],
        ]);
    }

    /**
     * Ürün-galeri bağını koparır; medya kütüphanesi kaydını silmez.
     */
    public function detachGalleryMedia(Media $media): bool
    {
        $attached = $this->media()
            ->whereKey($media->getKey())
            ->wherePivot('role', self::MEDIA_GALLERY)
            ->exists();

        if (! $attached) {
            return false;
        }

        $this->media()->detach($media->getKey());

        return true;
    }
}
