<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\CarrierProvider;
use App\Support\CarrierConfig;

final class CarrierManager
{
    public function __construct(private readonly CarrierConfig $config) {}

    public function provider(?string $carrier = null): CarrierProvider
    {
        $carrier ??= $this->config->defaultCarrier();

        return match ($carrier) {
            'dhl' => app(DhlCarrierProvider::class),
            default => app(ManualCarrierProvider::class),
        };
    }

    /**
     * @return list<CarrierProvider>
     */
    public function all(): array
    {
        return [
            app(ManualCarrierProvider::class),
            app(DhlCarrierProvider::class),
        ];
    }
}
