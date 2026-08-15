<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AdminOrderEditor
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    public function update(Order $order, array $data, array $items): Order
    {
        return DB::transaction(function () use ($order, $data, $items): Order {
            /** @var Order $order */
            $order = Order::query()->with('items.product')->lockForUpdate()->findOrFail($order->id);

            $this->syncItems($order, $items);

            $billing = array_merge($order->billing_address ?? [], [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address_line_1' => $data['address_line_1'],
                'address_line_2' => $data['address_line_2'] ?? null,
                'city' => $data['city'],
                'state' => $data['state'] ?? null,
                'postcode' => $data['postcode'] ?? null,
                'country' => $data['country'] ?? 'TR',
            ]);

            $subtotal = (float) $order->items()->sum('total');
            $discount = max(0, round((float) ($data['discount_total'] ?? 0), 2));
            $shipping = max(0, round((float) ($data['shipping_total'] ?? 0), 2));
            $grand = max(0, round($subtotal - $discount + $shipping, 2));

            $method = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? $order->payment_method))
                ?? PaymentMethod::Paytr;
            $status = OrderStatus::tryFrom((string) ($data['status'] ?? $order->status?->value))
                ?? $order->status
                ?? OrderStatus::Pending;

            $order->fill([
                'status' => $status,
                'payment_method' => $method->value,
                'payment_method_title' => $method->title(),
                'billing_address' => $billing,
                'shipping_address' => $billing,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'items_subtotal' => round($subtotal, 2),
                'grand_total' => $grand,
                'customer_note' => $data['customer_note'] ?? $order->customer_note,
            ]);
            $order->save();

            return $order->fresh(['items', 'customer']);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncItems(Order $order, array $rows): void
    {
        $kept = [];

        foreach ($rows as $row) {
            $remove = (bool) ($row['remove'] ?? false);
            $itemId = (int) ($row['id'] ?? 0);
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $unit = round((float) ($row['unit_price'] ?? 0), 2);

            if ($itemId > 0) {
                /** @var OrderItem|null $item */
                $item = $order->items->firstWhere('id', $itemId);
                if (! $item) {
                    continue;
                }

                if ($remove) {
                    $this->restoreStock($item, (int) $item->quantity);
                    $item->delete();
                    continue;
                }

                $delta = $qty - (int) $item->quantity;
                $this->applyStockDelta($item, $delta);
                $item->update([
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'total' => round($qty * $unit, 2),
                ]);
                $kept[] = $item->id;
                continue;
            }

            if ($remove || empty($row['product_id'])) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->findOrFail((int) $row['product_id']);
            $price = $unit > 0 ? $unit : (float) ($product->catalogPrice() ?? 0);

            if ($product->manage_stock && (int) $product->stock_quantity < $qty) {
                throw new InvalidArgumentException("{$product->name}: stokta en fazla {$product->stock_quantity} adet var.");
            }

            if ($product->manage_stock) {
                $product->decrement('stock_quantity', $qty);
                if ((int) $product->stock_quantity <= 0) {
                    $product->update(['stock_status' => StockStatus::OutOfStock]);
                }
            }

            $created = $order->items()->create([
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'quantity' => $qty,
                'unit_price' => $price,
                'total' => round($qty * $price, 2),
            ]);
            $kept[] = $created->id;
        }

        if ($order->items()->count() === 0) {
            throw new InvalidArgumentException('Siparişte en az bir ürün kalmalı.');
        }
    }

    private function applyStockDelta(OrderItem $item, int $delta): void
    {
        if ($delta === 0 || ! $item->product_id) {
            return;
        }

        $product = Product::query()->lockForUpdate()->find($item->product_id);
        if (! $product || ! $product->manage_stock) {
            return;
        }

        if ($delta > 0) {
            if ((int) $product->stock_quantity < $delta) {
                throw new InvalidArgumentException("{$item->name}: stokta ek {$delta} adet yok.");
            }
            $product->decrement('stock_quantity', $delta);
        } else {
            $product->increment('stock_quantity', abs($delta));
            $product->update(['stock_status' => StockStatus::InStock]);
        }
    }

    private function restoreStock(OrderItem $item, int $quantity): void
    {
        if (! $item->product_id || $quantity <= 0) {
            return;
        }

        $product = Product::query()->lockForUpdate()->find($item->product_id);
        if ($product?->manage_stock) {
            $product->increment('stock_quantity', $quantity);
            $product->update(['stock_status' => StockStatus::InStock]);
        }
    }
}
