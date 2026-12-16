<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;

class LegacyMediaAuditor
{
    /**
     * Eski medyanın public altında beklendiği kök klasör.
     */
    public function destinationRoot(): string
    {
        return public_path((string) config('kosar.legacy_media.public_path', 'wp-content/uploads'));
    }

    /**
     * @return array{checked: int, missing: list<array{id: int, legacy_path: string, destination: string}>}
     */
    public function audit(): array
    {
        $checked = 0;
        $missing = [];
        $root = rtrim($this->destinationRoot(), '\\/');

        foreach (Media::query()->whereNotNull('legacy_path')->orderBy('id')->cursor() as $media) {
            $relativePaths = $this->relativePaths($media);

            if ($relativePaths === []) {
                $checked++;
                $missing[] = [
                    'id' => (int) $media->getKey(),
                    'legacy_path' => (string) $media->legacy_path,
                    'destination' => '[invalid legacy path]',
                ];

                continue;
            }

            foreach ($relativePaths as $relative) {
                $checked++;
                $destination = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);

                if (! is_file($destination)) {
                    $missing[] = [
                        'id' => (int) $media->getKey(),
                        'legacy_path' => $relative,
                        'destination' => $destination,
                    ];
                }
            }
        }

        return compact('checked', 'missing');
    }

    /**
     * @return list<string>
     */
    private function relativePaths(Media $media): array
    {
        $original = ltrim(str_replace('\\', '/', (string) $media->legacy_path), '/');

        if ($original === '' || in_array('..', explode('/', $original), true)) {
            return [];
        }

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
