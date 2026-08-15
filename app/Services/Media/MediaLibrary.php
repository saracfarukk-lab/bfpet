<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Medya kutuphanesi.
 *
 * Dosyalar public/wp-content/uploads altinda yil/ay duzeninde saklanir; bu,
 * eski WordPress adresleriyle ayni koktur ve gecis sonrasi gorsel URL'lerinin
 * degismemesini saglar.
 */
class MediaLibrary
{
    public const DISK = 'media';

    public function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    public function store(UploadedFile $file, ?int $userId = null, ?string $alt = null): Media
    {
        $directory = now()->format('Y/m');
        $filename = $this->uniqueFilename($file, $directory);

        $this->disk()->putFileAs($directory, $file, $filename);

        $path = $directory.'/'.$filename;
        [$width, $height] = $this->dimensions($path);

        return Media::query()->create([
            'disk' => self::DISK,
            'path' => $path,
            'filename' => $filename,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $alt ?? $this->humanize($file->getClientOriginalName()),
            'title' => $this->humanize($file->getClientOriginalName()),
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Dosyayi diskten de siler. Eski WordPress medyasi silinmez: baska
     * sistemler (Google, pazaryerleri) hala o adresleri kullaniyor olabilir.
     */
    public function delete(Media $media): bool
    {
        if ($media->legacy_path !== null) {
            return false;
        }

        $this->disk()->delete($media->path);
        $media->delete();

        return true;
    }

    private function uniqueFilename(UploadedFile $file, string $directory): string
    {
        $extension = Str::lower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'dosya';

        $candidate = "{$base}.{$extension}";
        $suffix = 2;

        // Eski medyanin ustune yazilmamali; ayni adda dosya varsa numaralandirilir.
        while ($this->disk()->exists("{$directory}/{$candidate}")) {
            $candidate = "{$base}-{$suffix}.{$extension}";
            $suffix++;
        }

        return $candidate;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function dimensions(string $path): array
    {
        $absolute = $this->disk()->path($path);
        $size = @getimagesize($absolute);

        return $size === false ? [null, null] : [$size[0], $size[1]];
    }

    private function humanize(string $originalName): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);

        return Str::of($name)->replace(['-', '_'], ' ')->squish()->title()->value();
    }
}
