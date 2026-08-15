<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use App\Models\Media;
use App\Services\Seo\CanonicalUrl;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Eski medyayi public/wp-content/uploads altina, WP ile ayni goreli yolla koyar.
 * Kaynak WP klasorune yazmaz. Canli siteden yalnizca GET ile public dosya alir.
 */
class LegacyMediaSyncer
{
    /**
     * @return array{copied: int, downloaded: int, skipped: int, missing: int}
     */
    public function sync(bool $fromLive = false, bool $dryRun = false): array
    {
        $copied = 0;
        $downloaded = 0;
        $skipped = 0;
        $missing = 0;
        $root = $this->destinationRoot();
        $sourceRoot = $this->sourceRoot();

        foreach (Media::query()->whereNotNull('legacy_path')->cursor() as $media) {
            foreach ($this->relativePaths($media) as $relative) {
                $destination = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);

                if (is_file($destination)) {
                    $skipped++;

                    continue;
                }

                $source = $sourceRoot === null
                    ? null
                    : $sourceRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);

                if ($source !== null && is_file($source)) {
                    if (! $dryRun) {
                        $this->write($source, $destination, true);
                    }
                    $copied++;

                    continue;
                }

                if ($fromLive) {
                    if ($dryRun || $this->download($relative, $destination, $dryRun)) {
                        $downloaded++;

                        continue;
                    }
                }

                $missing++;
            }
        }

        return compact('copied', 'downloaded', 'skipped', 'missing');
    }

    public function destinationRoot(): string
    {
        return public_path((string) config('kosar.legacy_media.public_path', 'wp-content/uploads'));
    }

    public function sourceRoot(): ?string
    {
        $configured = (string) config('kosar.legacy_media.source_path', '');

        if ($configured !== '' && is_dir($configured)) {
            return rtrim($configured, '\\/');
        }

        foreach ((array) config('kosar.isolation.read_only_paths', []) as $path) {
            $uploads = rtrim((string) $path, '\\/').DIRECTORY_SEPARATOR.'wp-content'.DIRECTORY_SEPARATOR.'uploads';

            if (is_dir($uploads)) {
                return $uploads;
            }
        }

        return null;
    }

    public function filesOnDisk(): int
    {
        $root = $this->destinationRoot();

        if (! is_dir($root)) {
            return 0;
        }

        $count = 0;
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getFilename() !== '.gitkeep') {
                $count++;
            }
        }

        return $count;
    }

    private function download(string $relative, string $destination, bool $dryRun): bool
    {
        $url = CanonicalUrl::host().'/wp-content/uploads/'.$relative;

        if ($dryRun) {
            return true;
        }

        try {
            $response = Http::timeout(30)->get($url);
        } catch (Throwable) {
            return false;
        }

        if (! $response->successful() || $response->body() === '') {
            return false;
        }

        $this->write($response->body(), $destination, false);

        return true;
    }

    private function write(string $sourceOrContents, string $destination, bool $fromFile): void
    {
        $directory = dirname($destination);

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        if ($fromFile) {
            copy($sourceOrContents, $destination);

            return;
        }

        file_put_contents($destination, $sourceOrContents);
    }

    private function relative(string $path): string
    {
        $relative = ltrim(str_replace('\\', '/', $path), '/');

        if ($relative === '' || in_array('..', explode('/', $relative), true)) {
            throw new \InvalidArgumentException('Geçersiz legacy medya yolu: '.$path);
        }

        return $relative;
    }

    /**
     * @return list<string>
     */
    private function relativePaths(Media $media): array
    {
        $original = $this->relative((string) $media->legacy_path);
        $directory = trim(str_replace('\\', '/', dirname($original)), './');
        $paths = [$original];

        foreach ((array) $media->sizes as $size) {
            $file = basename((string) ($size['file'] ?? ''));

            if ($file !== '') {
                $paths[] = ($directory === '' ? '' : $directory.'/').$file;
            }
        }

        return array_values(array_unique($paths));
    }
}
