<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Enums\StockStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\StockMovement;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function available(Product $product, ?int $variationId = null): ?int
    {
        if (! $this->isManaged($product, $variationId)) {
            return null;
        }

        $onHand = $this->onHand($product, $variationId);
        $reserved = $this->reservedQuantity($product->id, $variationId);

        return max(0, $onHand - $reserved);
    }

    public function canFulfill(Product $product, int $quantity, ?int $variationId = null): bool
    {
        if ($quantity < 1) {
            return false;
        }

        if ($product->allow_backorders) {
            return true;
        }

        $available = $this->available($product, $variationId);

        return $available === null || $available >= $quantity;
    }

    public function reserveForOrder(Order $order): void
    {
        $minutes = (int) config('kosar.checkout.reservation_minutes', 45);
        $expires = now()->addMinutes($minutes);

        foreach ($order->items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->find($item->product_id);

            if ($product === null || ! $this->isManaged($product, $item->product_variation_id)) {
                continue;
            }

            if (! $this->canFulfill($product, $item->quantity, $item->product_variation_id)) {
                throw new \RuntimeException("{$item->name} için yeterli stok yok.");
            }

            StockReservation::query()->create([
                'product_id' => $product->id,
                'product_variation_id' => $item->product_variation_id,
                'order_id' => $order->id,
                'quantity' => $item->quantity,
                'expires_at' => $expires,
            ]);
        }
    }

    public function releaseForOrder(Order $order): void
    {
        StockReservation::query()
            ->where('order_id', $order->id)
            ->whereNull('released_at')
            ->update(['released_at' => now()]);
    }

    public function consumeForOrder(Order $order): void
    {
        if ($this->wasConsumed($order)) {
            $this->releaseForOrder($order);

            return;
        }

        foreach ($order->items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $this->adjust(
                productId: $item->product_id,
                variationId: $item->product_variation_id,
                change: -1 * $item->quantity,
                reason: StockMovement::REASON_ORDER,
                reference: $order,
                note: "Sipariş {$order->number}",
            );
        }

        $this->releaseForOrder($order);
    }

    public function restoreForOrder(Order $order, string $note = 'İade / iptal'): void
    {
        if (! $this->wasConsumed($order)) {
            $this->releaseForOrder($order);

            return;
        }

        foreach ($order->items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $this->adjust(
                productId: $item->product_id,
                variationId: $item->product_variation_id,
                change: $item->quantity,
                reason: StockMovement::REASON_RETURN,
                reference: $order,
                note: "{$note} · {$order->number}",
            );
        }

        $this->releaseForOrder($order);
    }

    /**
     * Kısmi iade satırları için stok geri yükleme.
     *
     * @param  list<array{product_id: int, product_variation_id: ?int, quantity: int}>  $lines
     */
    public function restoreLines(Order $order, array $lines, string $note = 'Kısmi iade'): void
    {
        if (! $this->wasConsumed($order) || $lines === []) {
            return;
        }

        foreach ($lines as $line) {
            $qty = (int) ($line['quantity'] ?? 0);
            $productId = (int) ($line['product_id'] ?? 0);

            if ($qty < 1 || $productId < 1) {
                continue;
            }

            $this->adjust(
                productId: $productId,
                variationId: isset($line['product_variation_id']) ? (int) $line['product_variation_id'] : null,
                change: $qty,
                reason: StockMovement::REASON_RETURN,
                reference: $order,
                note: "{$note} · {$order->number}",
            );
        }
    }

    public function releaseExpired(): int
    {
        return StockReservation::query()
            ->expired()
            ->update(['released_at' => now()]);
    }

    public function wasConsumed(Order $order): bool
    {
        return StockMovement::query()
            ->where('reason', StockMovement::REASON_ORDER)
            ->where('reference_type', $order->getMorphClass())
            ->where('reference_id', $order->id)
            ->where('quantity_change', '<', 0)
            ->exists();
    }

    public function adjust(
        int $productId,
        ?int $variationId,
        int $change,
        string $reason,
        ?object $reference = null,
        ?int $userId = null,
        ?string $note = null,
    ): void {
        if ($change === 0) {
            return;
        }

        DB::transaction(function () use ($productId, $variationId, $change, $reason, $reference, $userId, $note): void {
            if ($variationId !== null) {
                $variation = ProductVariation::query()->lockForUpdate()->find($variationId);

                // Stok takibi kapalı varyasyonda miktar tutulmaz; düşüm yapılırsa
                // ilk siparişte yanlışlıkla "stokta yok" olur.
                if ($variation === null || ! $variation->manage_stock) {
                    return;
                }

                $after = (int) $variation->stock_quantity + $change;
                $variation->forceFill([
                    'stock_quantity' => $after,
                    'stock_status' => $after > 0 ? StockStatus::InStock : StockStatus::OutOfStock,
                ])->save();

                $this->writeMovement($productId, $variationId, $change, $after, $reason, $reference, $userId, $note);

                return;
            }

            $product = Product::query()->lockForUpdate()->find($productId);

            if ($product === null || ! $product->manage_stock) {
                return;
            }

            $after = (int) $product->stock_quantity + $change;
            $product->forceFill([
                'stock_quantity' => $after,
                'stock_status' => $after > 0
                    ? StockStatus::InStock
                    : ($product->allow_backorders ? StockStatus::OnBackorder : StockStatus::OutOfStock),
            ])->save();

            $this->writeMovement($productId, null, $change, $after, $reason, $reference, $userId, $note);
        });
    }

    private function isManaged(Product $product, ?int $variationId): bool
    {
        if ($variationId !== null) {
            $variation = $product->relationLoaded('variations')
                ? $product->variations->firstWhere('id', $variationId)
                : ProductVariation::query()->find($variationId);

            return (bool) ($variation?->manage_stock ?? $product->manage_stock);
        }

        return $product->manage_stock;
    }

    private function onHand(Product $product, ?int $variationId): int
    {
        if ($variationId !== null) {
            $variation = $product->relationLoaded('variations')
                ? $product->variations->firstWhere('id', $variationId)
                : ProductVariation::query()->find($variationId);

            return (int) ($variation?->stock_quantity ?? 0);
        }

        return (int) $product->stock_quantity;
    }

    private function reservedQuantity(int $productId, ?int $variationId): int
    {
        return (int) StockReservation::query()
            ->active()
            ->where('product_id', $productId)
            ->when(
                $variationId !== null,
                fn ($query) => $query->where('product_variation_id', $variationId),
                fn ($query) => $query->whereNull('product_variation_id'),
            )
            ->sum('quantity');
    }

    private function writeMovement(
        int $productId,
        ?int $variationId,
        int $change,
        int $after,
        string $reason,
        ?object $reference,
        ?int $userId,
        ?string $note,
    ): void {
        StockMovement::query()->create([
            'product_id' => $productId,
            'product_variation_id' => $variationId,
            'reason' => $reason,
            'quantity_change' => $change,
            'quantity_after' => $after,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'user_id' => $userId,
            'note' => $note,
        ]);
    }
}
