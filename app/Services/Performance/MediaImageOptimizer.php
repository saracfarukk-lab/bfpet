<?php

declare(strict_types=1);

namespace App\Services\Performance;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Medya görselleri için WebP + isteğe bağlı yeniden boyutlandırma.
 * Orijinal dosya/URL korunur; türev sizes.webp alanına yazılır.
 */
final class MediaImageOptimizer
{
    public const BATCH_SIZE = 12;

    public const MAX_EDGE = 2000;

    public const WEBP_QUALITY = 82;

    /**
     * @return array{pending: int, ready: int, total_images: int, webp_supported: bool}
     */
    public function stats(): array
    {
        $images = Media::query()->where('mime_type', 'like', 'image/%')->count();
        $ready = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->whereNotNull('sizes->webp')
            ->count();

        return [
            'pending' => max(0, $images - $ready),
            'ready' => $ready,
            'total_images' => $images,
            'webp_supported' => function_exists('imagewebp'),
        ];
    }

    /**
     * @return array{processed: int, skipped: int, remaining: int, errors: int}
     */
    public function processBatch(int $limit = self::BATCH_SIZE): array
    {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('Sunucuda GD WebP desteği yok.');
        }

        @set_time_limit(90);

        $candidates = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->where(function ($q): void {
                $q->whereNull('sizes')
                    ->orWhereNull('sizes->webp');
            })
            ->orderBy('id')
            ->limit($limit + 50)
            ->get();

        $processed = 0;
        $skipped = 0;
        $errors = 0;
        $remaining = 0;

        foreach ($candidates as $media) {
            if ($processed >= $limit) {
                $remaining++;

                continue;
            }

            try {
                if ($this->optimize($media)) {
                    $processed++;
                } else {
                    $skipped++;
                }
            } catch (Throwable) {
                $errors++;
            }
        }

        return compact('processed', 'skipped', 'remaining', 'errors');
    }

    public function optimize(Media $media): bool
    {
        if (! $media->isImage() || ! function_exists('imagewebp')) {
            return false;
        }

        $disk = Storage::disk($media->disk);
        if (! $disk->exists($media->path)) {
            return false;
        }

        $absolute = $disk->path($media->path);
        $info = @getimagesize($absolute);
        if ($info === false) {
            return false;
        }

        [$width, $height, $type] = $info;
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($absolute),
            IMAGETYPE_PNG => @imagecreatefrompng($absolute),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolute) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($absolute),
            default => false,
        };

        if ($source === false) {
            return false;
        }

        $canvas = $this->maybeResize($source, (int) $width, (int) $height);
        if ($canvas !== $source) {
            imagedestroy($source);
            $source = $canvas;
            $width = imagesx($source);
            $height = imagesy($source);
        }

        if ($type === IMAGETYPE_PNG) {
            imagepalettetotruecolor($source);
            imagealphablending($source, true);
            imagesavealpha($source, true);
        }

        $webpRelative = $this->webpRelativePath($media->path);
        $webpAbsolute = $disk->path($webpRelative);
        $dir = dirname($webpAbsolute);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ok = imagewebp($source, $webpAbsolute, self::WEBP_QUALITY);
        imagedestroy($source);

        if (! $ok || ! is_file($webpAbsolute)) {
            return false;
        }

        $sizes = is_array($media->sizes) ? $media->sizes : [];
        $sizes['webp'] = [
            'file' => basename($webpRelative),
            'path' => $webpRelative,
            'width' => $width,
            'height' => $height,
            'size' => filesize($webpAbsolute) ?: null,
            'generated_at' => now()->toDateTimeString(),
        ];

        $media->forceFill(['sizes' => $sizes])->save();

        return true;
    }

    /**
     * @param  \GdImage  $source
     * @return \GdImage
     */
    private function maybeResize($source, int $width, int $height)
    {
        $max = max($width, $height);
        if ($max <= self::MAX_EDGE) {
            return $source;
        }

        $scale = self::MAX_EDGE / $max;
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));
        $resized = imagecreatetruecolor($newW, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);

        return $resized;
    }

    private function webpRelativePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if (str_ends_with(strtolower($path), '.webp')) {
            return $path;
        }

        return preg_replace('/\.[^.]+$/', '', $path).'.webp';
    }
}
