<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Enums\SyncStatus;
use App\Models\IntegrationLog;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;

class MarketplaceSyncService
{
    public function __construct(
        private readonly ProductAssembler $assembler,
        private readonly PriceCalculator $prices,
        private readonly MarketplaceClient $client,
    ) {}

    public function mapProduct(Product $product, Marketplace $marketplace): MarketplaceProduct
    {
        return MarketplaceProduct::query()->firstOrCreate(
            [
                'product_id' => $product->id,
                'marketplace' => $marketplace,
            ],
            ['status' => SyncStatus::None],
        );
    }

    public function push(MarketplaceProduct $row): MarketplaceProduct
    {
        $row->loadMissing(['product.categories', 'account']);
        $product = $row->product;
        $account = $row->account;

        if ($product === null) {
            return $this->fail($row, 'Ürün bulunamadı.');
        }

        if (! $row->marketplace->supportsProductApi()) {
            $row->fill([
                'status' => SyncStatus::Skipped,
                'error_message' => 'Akakçe XML feed kullanır; ürün API’si yok.',
                'last_synced_at' => now(),
            ])->save();

            $this->log($row, 'product.skip', true, $row->error_message);

            return $row;
        }

        if ($account === null || ! $account->is_active) {
            return $this->fail($row, 'Pazaryeri hesabı pasif veya yok.');
        }

        $errors = $this->assembler->errors($product, $row->marketplace, $row);

        if ($errors !== []) {
            return $this->fail($row, implode(' ', $errors), SyncStatus::Skipped);
        }

        $payload = $this->assembler->payload($product, $row);
        $result = $this->client->pushProduct($row, $payload);

        if (! $result->ok) {
            return $this->retryOrFail($row, $result->error ?: 'Gönderilemedi.');
        }

        $status = $row->marketplace->usesAsyncProductCreate()
            ? SyncStatus::Pending
            : SyncStatus::Sent;

        $row->fill([
            'status' => $status,
            'remote_reference' => $result->reference,
            'last_price' => $payload['sale_price'],
            'last_stock' => $payload['stock'],
            'error_message' => null,
            'retry_count' => 0,
            'next_retry_at' => null,
            'last_synced_at' => now(),
        ])->save();

        $this->log($row, 'product.push', $result->wasDryRun, $status->label());

        return $row->fresh() ?? $row;
    }

    public function syncPriceStock(MarketplaceAccount $account): int
    {
        if (! $account->is_active || ! $account->sync_price_stock || ! $account->marketplace->supportsProductApi()) {
            return 0;
        }

        $count = 0;
        $rows = MarketplaceProduct::query()
            ->with(['product', 'account'])
            ->where('marketplace', $account->marketplace)
            ->whereIn('status', [SyncStatus::Sent, SyncStatus::Pending])
            ->get();

        foreach ($rows as $row) {
            if ($row->product === null) {
                continue;
            }

            $payload = [
                'sku' => $row->product->sku,
                'sale_price' => $this->prices->salePrice($row->product, $account, $row),
                'stock' => $this->assembler->stockQty($row->product),
            ];

            $result = $this->client->updatePriceStock($account->marketplace, $payload);

            if (! $result->ok) {
                $this->retryOrFail($row, $result->error ?: 'Fiyat/stok güncellenemedi.');

                continue;
            }

            $row->fill([
                'last_price' => $payload['sale_price'],
                'last_stock' => $payload['stock'],
                'error_message' => null,
                'last_synced_at' => now(),
            ])->save();

            $this->log($row, 'priceStock.update', $result->wasDryRun, 'Fiyat/stok');
            $count++;
        }

        $account->update(['last_price_stock_sync_at' => now()]);

        return $count;
    }

    public function resolvePending(int $limit = 50): int
    {
        $resolved = 0;

        $rows = MarketplaceProduct::query()
            ->awaitingResolution()
            ->with(['product', 'account'])
            ->limit($limit)
            ->get();

        foreach ($rows as $row) {
            if ($row->status === SyncStatus::Error) {
                $this->push($row);
                $resolved++;

                continue;
            }

            if ($row->status === SyncStatus::Pending && $row->marketplace->usesAsyncProductCreate()) {
                $result = $this->client->resolveJob($row);

                if ($result->ok) {
                    $row->fill([
                        'status' => SyncStatus::Sent,
                        'error_message' => null,
                        'last_synced_at' => now(),
                    ])->save();
                    $this->log($row, 'product.resolve', $result->wasDryRun, 'Tamamlandı');
                } else {
                    $this->retryOrFail($row, $result->error ?: 'Batch sonucu alınamadı.');
                }

                $resolved++;
            }
        }

        return $resolved;
    }

    public function syncAllPriceStock(): int
    {
        $total = 0;

        foreach (MarketplaceAccount::query()->where('is_active', true)->where('sync_price_stock', true)->get() as $account) {
            $total += $this->syncPriceStock($account);
        }

        return $total;
    }

    private function fail(MarketplaceProduct $row, string $message, SyncStatus $status = SyncStatus::Error): MarketplaceProduct
    {
        $row->fill([
            'status' => $status,
            'error_message' => $message,
            'last_synced_at' => now(),
        ])->save();

        $this->log($row, 'product.fail', true, $message);

        return $row;
    }

    private function retryOrFail(MarketplaceProduct $row, string $message): MarketplaceProduct
    {
        $row->retry_count = (int) $row->retry_count + 1;
        $max = (int) config('kosar.marketplaces.max_retries', 5);

        $row->error_message = $message;
        $row->status = SyncStatus::Error;
        $row->last_synced_at = now();

        if ($row->retry_count < $max) {
            $row->next_retry_at = now()->addMinutes(2 ** min($row->retry_count, 4));
        } else {
            $row->next_retry_at = null;
        }

        $row->save();
        $this->log($row, 'product.retry', true, $message);

        return $row;
    }

    private function log(MarketplaceProduct $row, string $action, bool $dryRun, string $message): void
    {
        IntegrationLog::query()->create([
            'channel' => $row->marketplace->value,
            'level' => str_contains($action, 'fail') ? 'warning' : 'info',
            'action' => $action,
            'message' => $row->marketplace->label().': '.$message,
            'context' => [
                'product_id' => $row->product_id,
                'reference' => $row->remote_reference,
            ],
            'subject_type' => $row->getMorphClass(),
            'subject_id' => $row->id,
            'was_dry_run' => $dryRun,
        ]);
    }
}
