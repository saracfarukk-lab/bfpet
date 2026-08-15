<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\SeoBaseline;
use App\Models\UrlMap;
use App\Services\Media\LegacyMediaAuditor;

class SeoReleaseGate
{
    public function __construct(
        private readonly RedirectGraphAuditor $redirects,
        private readonly LegacyMediaAuditor $media,
    ) {}

    /**
     * @param  list<string>  $allowNew
     * @param  list<string>  $allowRemoved
     * @param  list<string>  $allowRedirected
     * @return array{differences: list<array{severity: string, path: string, issue: string}>, redirect_issues: list<array{type: string, source: string, detail: string}>, media: array{checked: int, missing: list<array{id: int, legacy_path: string, destination: string}>}, critical: int}
     */
    public function compare(array $allowNew = [], array $allowRemoved = [], array $allowRedirected = []): array
    {
        $allowNew = $this->normalizeAllowlist(array_merge(
            (array) config('seo-release.allowlist.new', []),
            $allowNew,
        ));
        $allowRemoved = $this->normalizeAllowlist(array_merge(
            (array) config('seo-release.allowlist.removed', []),
            $allowRemoved,
        ));
        $allowRedirected = $this->normalizeAllowlist(array_merge(
            (array) config('seo-release.allowlist.redirected', []),
            $allowRedirected,
        ));
        $live = SeoBaseline::query()->where('snapshot', SeoBaseline::SNAPSHOT_LIVE)->get()->keyBy('path');
        $laravel = SeoBaseline::query()->where('snapshot', SeoBaseline::SNAPSHOT_LARAVEL)->get()->keyBy('path');
        $differences = [];

        foreach ($live->keys()->merge($laravel->keys())->unique()->sort() as $path) {
            $old = $live->get($path);
            $new = $laravel->get($path);

            if ($old === null) {
                if (! in_array($path, $allowNew, true)) {
                    $differences[] = $this->issue('critical', $path, 'New URL is not allowlisted');
                }

                foreach ($this->laravelCriticalIssues($new) as $issue) {
                    $differences[] = $this->issue('critical', $path, $issue);
                }

                continue;
            }

            if ($new === null) {
                if (! in_array($path, $allowRemoved, true)) {
                    $differences[] = $this->issue('critical', $path, 'Live URL is missing from Laravel snapshot');
                }

                continue;
            }

            if ($old->http_status === 200
                && $new->http_status !== 200
                && ! in_array($path, $allowRedirected, true)) {
                $differences[] = $this->issue('critical', $path, "Live 200 became HTTP {$new->http_status}");
            }

            foreach ($this->laravelCriticalIssues($new) as $issue) {
                $differences[] = $this->issue('critical', $path, $issue);
            }

            if (! $this->isNoindex($old->robots) && $this->isNoindex($new->robots)) {
                $differences[] = $this->issue('critical', $path, 'Indexable live URL became noindex');
            }

            foreach ($old->diff($new) as $field => $values) {
                $differences[] = $this->issue(
                    'notice',
                    $path,
                    "{$field}: ".json_encode($values['live'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                        .' -> '.json_encode($values['laravel'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                );
            }
        }

        $redirectIssues = $this->redirects->audit();
        $media = $this->media->audit();
        $critical = count(array_filter($differences, fn (array $item): bool => $item['severity'] === 'critical'))
            + count($redirectIssues)
            + count($media['missing']);

        return [
            'differences' => $differences,
            'redirect_issues' => $redirectIssues,
            'media' => $media,
            'critical' => $critical,
        ];
    }

    /**
     * @return array{severity: string, path: string, issue: string}
     */
    private function issue(string $severity, string $path, string $issue): array
    {
        return compact('severity', 'path', 'issue');
    }

    private function isNoindex(?string $robots): bool
    {
        return preg_match('/(?:^|[\s,])noindex(?:$|[\s,])/i', (string) $robots) === 1;
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function normalizeAllowlist(array $paths): array
    {
        return array_values(array_unique(array_map(
            fn (string $path): string => UrlMap::normalize($path),
            $paths,
        )));
    }

    /**
     * @return list<string>
     */
    private function laravelCriticalIssues(SeoBaseline $snapshot): array
    {
        $issues = [];

        if ($snapshot->redirect_error !== null) {
            $issues[] = 'Redirect failed: '.$snapshot->redirect_error;
        }

        if ($snapshot->redirect_count > 0
            && ($snapshot->final_http_status === null || $snapshot->final_http_status >= 400)) {
            $issues[] = 'Redirect target returned HTTP '.($snapshot->final_http_status ?? 'none');
        }

        $effectiveStatus = $snapshot->final_http_status ?? $snapshot->http_status;

        if ($effectiveStatus !== null && $effectiveStatus < 400) {
            if (blank($snapshot->canonical)) {
                $issues[] = 'Canonical is missing';
            } elseif (parse_url((string) $snapshot->canonical, PHP_URL_HOST)
                !== parse_url((string) config('kosar.site.canonical_host'), PHP_URL_HOST)) {
                $issues[] = 'Canonical host is not the configured production host';
            }

            if (blank($snapshot->title)) {
                $issues[] = 'Title is missing';
            }

            if ($snapshot->h1_count !== 1) {
                $issues[] = "Expected one H1, found {$snapshot->h1_count}";
            }
        }

        return $issues;
    }
}
