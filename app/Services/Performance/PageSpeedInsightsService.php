<?php

declare(strict_types=1);

namespace App\Services\Performance;

use App\Models\PageSpeedAudit;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PageSpeedInsightsService
{
    private const API_URL = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    /** @var list<string> */
    private const OPPORTUNITY_AUDITS = [
        'render-blocking-resources',
        'unused-css-rules',
        'unused-javascript',
        'modern-image-formats',
        'uses-optimized-images',
        'uses-responsive-images',
        'offscreen-images',
        'server-response-time',
        'total-byte-weight',
    ];

    public static function isConfigured(): bool
    {
        return filled(self::apiKey());
    }

    public static function apiKey(): string
    {
        return trim((string) config('kosar.pagespeed.api_key', ''));
    }

    public static function auditBaseUrl(): string
    {
        return rtrim((string) config('kosar.pagespeed.audit_base_url', config('app.url')), '/');
    }

    public static function canReachFromGoogle(): bool
    {
        $base = strtolower(self::auditBaseUrl());

        return ! str_contains($base, 'localhost')
            && ! str_contains($base, '127.0.0.1')
            && ! str_contains($base, '0.0.0.0')
            && str_starts_with($base, 'http');
    }

    /**
     * @return list<array{key: string, label: string, url: string}>
     */
    public function defaultTargets(): array
    {
        $base = self::auditBaseUrl();

        return [
            ['key' => 'home', 'label' => 'Ana sayfa', 'url' => $base.'/'],
            ['key' => 'search', 'label' => 'Arama', 'url' => $base.'/ara/'],
            ['key' => 'account', 'label' => 'Hesap girişi', 'url' => $base.'/hesabim/giris/'],
        ];
    }

    /**
     * @return array{
     *     performance_score: ?int,
     *     fcp_ms: ?int,
     *     lcp_ms: ?int,
     *     cls: ?float,
     *     tbt_ms: ?int,
     *     speed_index_ms: ?int,
     *     opportunities: list<array{title: string, description: string, savings_ms: ?int}>
     * }
     */
    public function parseResponse(array $payload): array
    {
        $lighthouse = $payload['lighthouseResult'] ?? [];
        $audits = $lighthouse['audits'] ?? [];
        $categories = $lighthouse['categories'] ?? [];
        $scoreRaw = $categories['performance']['score'] ?? null;

        return [
            'performance_score' => is_numeric($scoreRaw) ? (int) round((float) $scoreRaw * 100) : null,
            'fcp_ms' => $this->auditMs($audits, 'first-contentful-paint'),
            'lcp_ms' => $this->auditMs($audits, 'largest-contentful-paint'),
            'cls' => $this->auditFloat($audits, 'cumulative-layout-shift'),
            'tbt_ms' => $this->auditMs($audits, 'total-blocking-time'),
            'speed_index_ms' => $this->auditMs($audits, 'speed-index'),
            'opportunities' => $this->parseOpportunities($audits),
        ];
    }

    /**
     * @param  array{key: string, label: string, url: string}  $target
     */
    public function auditAndStore(array $target, string $strategy): PageSpeedAudit
    {
        if (! self::isConfigured()) {
            throw new RuntimeException('PageSpeed API anahtarı tanımlı değil (PAGESPEED_API_KEY).');
        }

        if (! in_array($strategy, ['mobile', 'desktop'], true)) {
            throw new RuntimeException('Geçersiz strategy.');
        }

        try {
            $payload = $this->fetch($target['url'], $strategy);
            $parsed = $this->parseResponse($payload);

            return PageSpeedAudit::query()->create([
                'page_key' => $target['key'],
                'label' => $target['label'],
                'url' => $target['url'],
                'strategy' => $strategy,
                'performance_score' => $parsed['performance_score'],
                'fcp_ms' => $parsed['fcp_ms'],
                'lcp_ms' => $parsed['lcp_ms'],
                'cls' => $parsed['cls'],
                'tbt_ms' => $parsed['tbt_ms'],
                'speed_index_ms' => $parsed['speed_index_ms'],
                'opportunities' => $parsed['opportunities'],
                'error_message' => null,
                'measured_at' => now(),
            ]);
        } catch (RequestException $e) {
            return PageSpeedAudit::query()->create([
                'page_key' => $target['key'],
                'label' => $target['label'],
                'url' => $target['url'],
                'strategy' => $strategy,
                'error_message' => 'API hata: HTTP '.$e->response?->status(),
                'measured_at' => now(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function fetch(string $url, string $strategy): array
    {
        $response = Http::timeout(90)->get(self::API_URL, [
            'url' => $url,
            'key' => self::apiKey(),
            'strategy' => $strategy,
            'category' => 'performance',
        ]);

        if (! $response->successful()) {
            throw new RequestException($response);
        }

        return $response->json() ?? [];
    }

    /**
     * @param  array<string, mixed>  $audits
     * @return list<array{title: string, description: string, savings_ms: ?int}>
     */
    private function parseOpportunities(array $audits): array
    {
        $rows = [];

        foreach (self::OPPORTUNITY_AUDITS as $key) {
            $audit = $audits[$key] ?? null;
            if (! is_array($audit) || ($audit['score'] ?? 1) >= 0.9) {
                continue;
            }

            $rows[] = [
                'title' => (string) ($audit['title'] ?? $key),
                'description' => strip_tags((string) ($audit['description'] ?? '')),
                'savings_ms' => isset($audit['numericValue']) ? (int) round((float) $audit['numericValue']) : null,
            ];
        }

        return array_slice($rows, 0, 8);
    }

    /** @param  array<string, mixed>  $audits */
    private function auditMs(array $audits, string $key): ?int
    {
        $value = $audits[$key]['numericValue'] ?? null;

        return is_numeric($value) ? (int) round((float) $value) : null;
    }

    /** @param  array<string, mixed>  $audits */
    private function auditFloat(array $audits, string $key): ?float
    {
        $value = $audits[$key]['numericValue'] ?? null;

        return is_numeric($value) ? round((float) $value, 3) : null;
    }
}
