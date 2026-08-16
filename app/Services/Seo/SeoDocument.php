<?php

declare(strict_types=1);

namespace App\Services\Seo;

final class SeoDocument
{
    /**
     * @param  list<array<string, mixed>>  $graph
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly string $canonical,
        public readonly string $robots,
        public readonly string $ogTitle,
        public readonly ?string $ogDescription,
        public readonly ?string $ogImage,
        public readonly string $ogType,
        public readonly array $graph,
        public readonly ?string $previousUrl = null,
        public readonly ?string $nextUrl = null,
        public readonly ?int $ogImageWidth = null,
        public readonly ?int $ogImageHeight = null,
        public readonly ?string $twitterCard = null,
    ) {}

    public function jsonLd(): string
    {
        return (string) json_encode([
            '@context' => 'https://schema.org',
            '@graph' => $this->graph,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
