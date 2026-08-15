<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\SeoBaseline;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SeoSnapshotCapturer
{
    /**
     * @return array{captured: int, errors: int}
     */
    public function capture(string $snapshot, string $baseUrl, ?string $pathFile = null): array
    {
        if (! in_array($snapshot, [SeoBaseline::SNAPSHOT_LIVE, SeoBaseline::SNAPSHOT_LARAVEL], true)) {
            throw new RuntimeException("Unknown snapshot: {$snapshot}");
        }

        $baseUrl = rtrim($baseUrl, '/');

        if (! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('The --base value must be an absolute HTTP(S) URL.');
        }

        $captured = 0;
        $errors = 0;
        $paths = app(SeoPathManifest::class)->paths($pathFile);

        foreach ($paths as $path) {
            $values = $this->fetch($baseUrl, $path);
            SeoBaseline::query()->updateOrCreate(
                ['snapshot' => $snapshot, 'path' => $path],
                $values + ['captured_at' => now()],
            );
            $captured++;

            if ($values['redirect_error'] !== null) {
                $errors++;
            }
        }

        SeoBaseline::query()
            ->where('snapshot', $snapshot)
            ->whereNotIn('path', $paths)
            ->delete();

        return compact('captured', 'errors');
    }

    /**
     * @return array<string, mixed>
     */
    public function fetch(string $baseUrl, string $path): array
    {
        $url = rtrim($baseUrl, '/').'/'.ltrim($path, '/');
        $initialStatus = null;
        $redirects = 0;
        $error = null;
        $response = null;
        $limit = max(1, (int) config('seo-release.redirect_limit', 10));
        $visited = [$url => true];

        try {
            while (true) {
                $response = Http::timeout((int) config('seo-release.request_timeout', 20))
                    ->withOptions(['allow_redirects' => false])
                    ->get($url);
                $initialStatus ??= $response->status();

                if (! $response->redirect()) {
                    break;
                }

                if ($redirects >= $limit) {
                    $error = 'too_many_redirects';
                    break;
                }

                $location = $response->header('Location');

                if ($location === '') {
                    $error = 'missing_location';
                    break;
                }

                $url = $this->resolveUrl($url, $location);
                $redirects++;

                if (isset($visited[$url])) {
                    $error = 'redirect_loop';
                    break;
                }

                $visited[$url] = true;
            }
        } catch (Throwable $exception) {
            $error = 'request_failed: '.$exception->getMessage();
        }

        $document = $response instanceof Response ? $this->parse($response->body()) : null;
        $xpath = $document === null ? null : new DOMXPath($document);
        $schema = $xpath === null
            ? ['types' => [], 'raw' => [], 'breadcrumbs' => []]
            : $this->schemas($xpath);

        return [
            'http_status' => $initialStatus,
            'final_http_status' => $response?->status(),
            'final_url' => $url,
            'redirect_count' => $redirects,
            'redirect_error' => $error,
            'title' => $this->text($xpath, '//title[1]'),
            'meta_description' => $this->attribute($xpath, '//meta[translate(@name, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")="description"][1]', 'content'),
            'h1' => $this->text($xpath, '//h1[1]'),
            'h1_count' => $xpath?->query('//h1')->length ?? 0,
            'canonical' => $this->attribute($xpath, '//link[contains(concat(" ", translate(@rel, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz"), " "), " canonical ")][1]', 'href'),
            'robots' => $this->robots($xpath, $response),
            'open_graph' => $this->openGraph($xpath),
            'schema_types' => $schema['types'],
            'schema_raw' => $schema['raw'],
            'breadcrumb' => $schema['breadcrumbs'],
            'internal_links' => $this->internalLinks($xpath, $url),
            'images' => $this->images($xpath),
        ];
    }

    private function parse(string $html): ?DOMDocument
    {
        if (trim($html) === '') {
            return null;
        }

        $document = new DOMDocument;

        return @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html) ? $document : null;
    }

    private function text(?DOMXPath $xpath, string $query): ?string
    {
        $node = $xpath?->query($query)->item(0);
        $value = $node === null ? '' : trim(preg_replace('/\s+/u', ' ', $node->textContent) ?? '');

        return $value === '' ? null : $value;
    }

    private function attribute(?DOMXPath $xpath, string $query, string $attribute): ?string
    {
        $node = $xpath?->query($query)->item(0);
        $value = $node instanceof DOMElement ? trim($node->getAttribute($attribute)) : '';

        return $value === '' ? null : $value;
    }

    private function robots(?DOMXPath $xpath, ?Response $response): ?string
    {
        $meta = $this->attribute($xpath, '//meta[translate(@name, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")="robots"][1]', 'content');
        $header = trim((string) $response?->header('X-Robots-Tag'));
        $values = array_filter([$meta, $header]);

        return $values === [] ? null : implode(', ', $values);
    }

    /**
     * @return array<string, string>
     */
    private function openGraph(?DOMXPath $xpath): array
    {
        $result = [];

        foreach ($xpath?->query('//meta[starts-with(translate(@property, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz"), "og:")]') ?? [] as $node) {
            if ($node instanceof DOMElement) {
                $result[$node->getAttribute('property')] = $node->getAttribute('content');
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * @return array{types: list<string>, raw: list<mixed>, breadcrumbs: list<mixed>}
     */
    private function schemas(DOMXPath $xpath): array
    {
        $raw = [];
        $types = [];
        $breadcrumbs = [];

        foreach ($xpath->query('//script[translate(@type, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")="application/ld+json"]') ?: [] as $node) {
            try {
                $decoded = json_decode($node->textContent, true, 512, JSON_THROW_ON_ERROR);
                $raw[] = $decoded;
                $this->collectSchema($decoded, $types, $breadcrumbs);
            } catch (Throwable) {
                $raw[] = $node->textContent;
            }
        }

        $types = array_values(array_unique($types));
        sort($types, SORT_STRING);

        return compact('types', 'raw', 'breadcrumbs');
    }

    /**
     * @param  list<string>  $types
     * @param  list<mixed>  $breadcrumbs
     */
    private function collectSchema(mixed $value, array &$types, array &$breadcrumbs): void
    {
        if (! is_array($value)) {
            return;
        }

        if (isset($value['@type'])) {
            foreach ((array) $value['@type'] as $type) {
                if (is_string($type)) {
                    $types[] = $type;

                    if ($type === 'BreadcrumbList' && isset($value['itemListElement'])) {
                        $breadcrumbs[] = $value['itemListElement'];
                    }
                }
            }
        }

        foreach ($value as $child) {
            $this->collectSchema($child, $types, $breadcrumbs);
        }
    }

    /**
     * @return list<string>
     */
    private function internalLinks(?DOMXPath $xpath, string $pageUrl): array
    {
        $links = [];
        $host = parse_url($pageUrl, PHP_URL_HOST);

        foreach ($xpath?->query('//a[@href]') ?? [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $href = trim($node->getAttribute('href'));

            if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|javascript):/i', $href)) {
                continue;
            }

            $absolute = $this->resolveUrl($pageUrl, $href);

            if (parse_url($absolute, PHP_URL_HOST) === $host) {
                $links[] = $absolute;
            }
        }

        $links = array_values(array_unique($links));
        sort($links, SORT_STRING);

        return $links;
    }

    /**
     * @return list<array{src: string, alt: string}>
     */
    private function images(?DOMXPath $xpath): array
    {
        $images = [];

        foreach ($xpath?->query('//img[@src]') ?? [] as $node) {
            if ($node instanceof DOMElement) {
                $images[] = ['src' => $node->getAttribute('src'), 'alt' => $node->getAttribute('alt')];
            }
        }

        return $images;
    }

    private function resolveUrl(string $current, string $target): string
    {
        if (filter_var($target, FILTER_VALIDATE_URL)) {
            return $target;
        }

        $parts = parse_url($current);
        $origin = ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? '');

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        if (str_starts_with($target, '//')) {
            return ($parts['scheme'] ?? 'http').':'.$target;
        }

        if (str_starts_with($target, '/')) {
            return $origin.$target;
        }

        $directory = rtrim(str_replace('\\', '/', dirname($parts['path'] ?? '/')), '/');

        return $origin.($directory === '' ? '' : $directory).'/'.$target;
    }
}
