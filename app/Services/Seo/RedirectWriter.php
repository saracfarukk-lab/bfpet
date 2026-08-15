<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Redirect;
use App\Models\UrlMap;

class RedirectWriter
{
    public function move(string $from, string $to, string $source = 'slug-change'): void
    {
        $from = UrlMap::normalize($from);
        $to = UrlMap::normalize($to);

        if ($from === $to || $from === '/') {
            return;
        }

        Redirect::query()
            ->where('target_path', $from)
            ->update(['target_path' => $to]);

        Redirect::query()->updateOrCreate(
            ['source_path' => $from, 'is_regex' => false],
            [
                'target_path' => $to,
                'status_code' => 301,
                'is_active' => true,
                'source' => $source,
            ],
        );
    }

    public function syncLegacyRules(): int
    {
        $count = 0;

        foreach (config('kosar.seo.legacy_redirects') as $index => $rule) {
            $isRegex = (bool) ($rule['is_regex'] ?? false);
            $status = (int) ($rule['status'] ?? 301);
            $status = in_array($status, [301, 302, 307, 308, 410], true) ? $status : 301;
            $target = $status === 410 || blank($rule['target'] ?? null)
                ? null
                : ($isRegex ? (string) $rule['target'] : UrlMap::normalize((string) $rule['target']));

            Redirect::query()->updateOrCreate(
                [
                    'source_path' => $isRegex ? (string) $rule['source'] : UrlMap::normalize((string) $rule['source']),
                    'is_regex' => $isRegex,
                ],
                [
                    'target_path' => $target,
                    'status_code' => $status,
                    'is_active' => true,
                    'position' => $index,
                    'source' => 'mu-plugin',
                    'notes' => $rule['notes'] ?? null,
                ],
            );
            $count++;
        }

        return $count;
    }
}
