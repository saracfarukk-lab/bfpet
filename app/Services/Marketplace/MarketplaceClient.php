<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Http;

/**
 * Tek HTTP kapisi. Saglayiciye ozel URL/auth Aşama 12'de doldurulur;
 * Aşama 9'da canli bayrak kapali oldugu icin yalnizca dry-run doner.
 */
class MarketplaceClient
{
    public function __construct(private readonly LiveWriteGuard $guard) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function pushProduct(MarketplaceProduct $row, array $payload): GatewayResult
    {
        return $this->send($row->marketplace, 'product.push', $payload, 'dry-run-batch-'.$row->id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updatePriceStock(Marketplace $marketplace, array $payload): GatewayResult
    {
        return $this->send($marketplace, 'priceStock.update', $payload, 'dry-run-price-'.$payload['sku']);
    }

    public function resolveJob(MarketplaceProduct $row): GatewayResult
    {
        return $this->send($row->marketplace, 'product.resolve', [
            'reference' => $row->remote_reference,
        ], $row->remote_reference ?: 'dry-run-resolved-'.$row->id);
    }

    public function testConnection(MarketplaceAccount $account): GatewayResult
    {
        if (! $account->hasCredentials()) {
            return new GatewayResult(
                ok: false,
                wasDryRun: true,
                error: 'Kimlik bilgileri eksik.',
            );
        }

        return $this->send($account->marketplace, 'connection.test', [
            'account_id' => $account->id,
            'label' => $account->label,
        ], 'dry-run-connection-'.$account->id);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchOrders(MarketplaceAccount $account): array
    {
        $result = $this->guard->run(
            LiveWriteGuard::CHANNEL_MARKETPLACE,
            $account->marketplace->value.'.orders.fetch',
            function () use ($account): array {
                $response = Http::timeout(20)->get('https://example.invalid/'.$account->marketplace->value.'/orders');

                return $response->json('orders') ?? [];
            },
            fn (): array => [],
            ['marketplace' => $account->marketplace->value],
        );

        return is_array($result) ? $result : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(Marketplace $marketplace, string $operation, array $payload, string $dryRunReference): GatewayResult
    {
        /** @var GatewayResult $result */
        $result = $this->guard->run(
            LiveWriteGuard::CHANNEL_MARKETPLACE,
            $marketplace->value.'.'.$operation,
            function () use ($marketplace, $operation, $payload): GatewayResult {
                $response = Http::timeout(20)
                    ->asJson()
                    ->post('https://example.invalid/'.$marketplace->value.'/'.$operation, $payload);

                $json = $response->json() ?? [];
                $ok = $response->successful() && (($json['status'] ?? 'success') !== 'error');

                return new GatewayResult(
                    ok: $ok,
                    wasDryRun: false,
                    reference: isset($json['id']) ? (string) $json['id'] : null,
                    error: $ok ? null : (string) ($json['message'] ?? 'HTTP '.$response->status()),
                    response: is_array($json) ? $json : [],
                );
            },
            fn (): GatewayResult => new GatewayResult(
                ok: true,
                wasDryRun: true,
                reference: $dryRunReference,
                response: ['status' => 'success', 'dry_run' => true, 'payload' => $payload],
            ),
            ['sku' => $payload['sku'] ?? null],
        );

        return $result;
    }
}
