<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

final readonly class GatewayResult
{
    /**
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        public bool $ok,
        public bool $wasDryRun,
        public ?string $reference = null,
        public ?string $error = null,
        public array $response = [],
    ) {}
}
