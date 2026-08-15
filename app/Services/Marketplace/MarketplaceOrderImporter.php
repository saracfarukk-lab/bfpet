<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Enums\OrderStatus;
use App\Models\IntegrationLog;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceOrder;
use App\Models\Order;
use App\Models\Product;
use App\Services\CommonPanel\CommonPanelDispatcher;
use App\Services\Notifications\OrderNotifier;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;

class MarketplaceOrderImporter
{
    public function __construct(
        private readonly MarketplaceClient $client,
        private readonly StockService $stock,
        private readonly OrderNotifier $notifier,
        private readonly CommonPanelDispatcher $commonPanel,
    ) {}

    public function fetchActiveAccounts(): int
    {
        $imported = 0;

        $accounts = MarketplaceAccount::query()
            ->where('is_active', true)
            ->where('sync_orders', true)
            ->get()
            ->filter(fn (MarketplaceAccount $account): bool => $account->marketplace->supportsOrderApi());

        foreach ($accounts as $account) {
            $imported += $this->fetch($account);
        }

        return $imported;
    }

    public function fetch(MarketplaceAccount $account): int
    {
        $remote = $this->client->fetchOrders($account);
        $count = 0;

        foreach ($remote as $payload) {
            $id = (string) ($payload['id'] ?? $payload['orderNumber'] ?? '');

            if ($id === '') {
                continue;
            }

            $this->ingest($account->marketplace, $id, $payload);
            $count++;
        }

        $account->update(['last_order_fetch_at' => now()]);

        IntegrationLog::query()->create([
            'channel' => $account->marketplace->value,
            'action' => 'orders.fetch',
            'message' => $account->marketplace->label().' sipariş çekimi: '.$count.' kayıt',
            'context' => ['count' => $count],
            'was_dry_run' => true,
        ]);

        return $count;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function ingest(Marketplace $marketplace, string $remoteId, array $payload): MarketplaceOrder
    {
        return DB::transaction(function () use ($marketplace, $remoteId, $payload): MarketplaceOrder {
            $record = MarketplaceOrder::query()
                ->where('marketplace', $marketplace)
                ->where('remote_order_id', $remoteId)
                ->lockForUpdate()
                ->first();

            if ($record?->status === 'imported' && $record->order_id) {
                return $record;
            }

            $record ??= MarketplaceOrder::query()->create([
                'marketplace' => $marketplace,
                'remote_order_id' => $remoteId,
                'status' => 'new',
                'payload' => $payload,
                'remote_status' => $payload['status'] ?? null,
            ]);

            $order = $this->createLocalOrder($marketplace, $remoteId, $payload);
            $this->stock->consumeForOrder($order);
            $this->notifier->notifyIfDue($order);
            $this->commonPanel->queue($order);

            $record->fill([
                'order_id' => $order->id,
                'status' => 'imported',
                'payload' => $payload,
                'import_error' => null,
                'imported_at' => now(),
            ])->save();

            return $record->fresh() ?? $record;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createLocalOrder(Marketplace $marketplace, string $remoteId, array $payload): Order
    {
        $items = $payload['items'] ?? [];
        $total = (float) ($payload['total'] ?? 0);

        $order = Order::query()->create([
            'number' => Order::nextNumber(),
            'status' => OrderStatus::Processing,
            'currency' => config('kosar.site.currency'),
            'grand_total' => $total > 0 ? $total : $this->itemsTotal($items),
            'items_subtotal' => $total > 0 ? $total : $this->itemsTotal($items),
            'payment_method' => $marketplace->value,
            'payment_method_title' => $marketplace->label(),
            'paid_at' => now(),
            'billing_address' => [
                'first_name' => $payload['customer_name'] ?? $marketplace->label(),
                'last_name' => '',
                'phone' => $payload['phone'] ?? '',
                'city' => $payload['city'] ?? '',
                'district' => $payload['district'] ?? '',
                'address_line_1' => $payload['address'] ?? '',
                'country' => 'TR',
            ],
            'shipping_address' => [
                'first_name' => $payload['customer_name'] ?? $marketplace->label(),
                'city' => $payload['city'] ?? '',
                'district' => $payload['district'] ?? '',
                'address_line_1' => $payload['address'] ?? '',
                'country' => 'TR',
            ],
            'created_via' => 'marketplace',
            'customer_note' => 'Pazaryeri siparişi '.$remoteId,
            'placed_at' => now(),
            'is_free_shipping' => true,
        ]);

        foreach ($items as $item) {
            $sku = (string) ($item['sku'] ?? '');
            $product = $sku !== '' ? Product::query()->where('sku', $sku)->first() : null;
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $line = (float) ($item['total'] ?? 0);

            $order->items()->create([
                'product_id' => $product?->id,
                'name' => (string) ($item['name'] ?? $sku ?: 'Pazaryeri kalemi'),
                'sku' => $sku ?: $product?->sku,
                'quantity' => $qty,
                'unit_price' => $qty > 0 ? round($line / $qty, 2) : $line,
                'subtotal' => $line,
                'total' => $line,
            ]);
        }

        return $order->load('items');
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function itemsTotal(array $items): float
    {
        $sum = 0;

        foreach ($items as $item) {
            $sum += (float) ($item['total'] ?? 0);
        }

        return $sum > 0 ? $sum : 0.01;
    }
}
