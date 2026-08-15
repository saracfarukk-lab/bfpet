<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AdminOrderCreator
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{product_id: int, quantity: int, unit_price?: float|string|null}>  $items
     */
    public function create(array $data, array $items, ?int $adminUserId = null): Order
    {
        $lines = array_values(array_filter($items, fn (array $row): bool => (int) ($row['product_id'] ?? 0) > 0 && (int) ($row['quantity'] ?? 0) > 0));

        if ($lines === []) {
            throw new InvalidArgumentException('En az bir ürün satırı gerekli.');
        }

        return DB::transaction(function () use ($data, $lines, $adminUserId): Order {
            $customer = $this->resolveCustomer($data);
            $prepared = [];
            $subtotal = 0.0;

            foreach ($lines as $row) {
                /** @var Product $product */
                $product = Product::query()->lockForUpdate()->findOrFail((int) $row['product_id']);
                $qty = max(1, (int) $row['quantity']);
                $unit = isset($row['unit_price']) && $row['unit_price'] !== '' && $row['unit_price'] !== null
                    ? (float) $row['unit_price']
                    : (float) ($product->catalogPrice() ?? 0);

                if ($unit <= 0) {
                    throw new InvalidArgumentException("{$product->name} için geçerli birim fiyat gerekli.");
                }

                if ($product->manage_stock && (int) $product->stock_quantity < $qty) {
                    throw new InvalidArgumentException("{$product->name}: stokta en fazla {$product->stock_quantity} adet var.");
                }

                $lineTotal = round($unit * $qty, 2);
                $subtotal += $lineTotal;
                $prepared[] = compact('product', 'qty', 'unit', 'lineTotal');
            }

            $discount = max(0, round((float) ($data['discount_total'] ?? 0), 2));
            $shipping = max(0, round((float) ($data['shipping_total'] ?? 0), 2));
            $grand = max(0, round($subtotal - $discount + $shipping, 2));

            $method = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? '')) ?? PaymentMethod::Paytr;
            $status = OrderStatus::tryFrom((string) ($data['status'] ?? '')) ?? OrderStatus::Processing;

            $billing = [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'],
                'address_line_1' => $data['address_line_1'] ?? '',
                'address_line_2' => $data['address_line_2'] ?? null,
                'city' => $data['city'] ?? '',
                'state' => $data['state'] ?? null,
                'postcode' => $data['postcode'] ?? null,
                'country' => $data['country'] ?? 'TR',
            ];

            $order = Order::query()->create([
                'number' => Order::nextNumber(),
                'customer_id' => $customer?->id,
                'status' => $status,
                'currency' => config('kosar.site.currency', 'TRY'),
                'items_subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'tax_total' => 0,
                'grand_total' => $grand,
                'payment_method' => $method->value,
                'payment_method_title' => $method->title(),
                'shipping_method' => $shipping <= 0 ? 'free_shipping' : 'flat',
                'shipping_method_title' => $shipping <= 0
                    ? (string) config('kosar.shipping.free_shipping_label')
                    : 'Standart kargo',
                'is_free_shipping' => $shipping <= 0,
                'billing_address' => $billing,
                'shipping_address' => $billing,
                'customer_note' => $data['customer_note'] ?? null,
                'created_via' => 'admin',
                'placed_at' => now(),
                'paid_at' => in_array($status, [OrderStatus::Processing, OrderStatus::Completed], true) ? now() : null,
            ]);

            foreach ($prepared as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'name' => $line['product']->name,
                    'sku' => $line['product']->sku,
                    'quantity' => $line['qty'],
                    'unit_price' => $line['unit'],
                    'subtotal' => $line['lineTotal'],
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'total' => $line['lineTotal'],
                ]);

                if ($line['product']->manage_stock) {
                    $line['product']->stock_quantity = max(0, (int) $line['product']->stock_quantity - $line['qty']);
                    if ($line['product']->stock_quantity <= 0) {
                        $line['product']->stock_status = StockStatus::OutOfStock;
                    }
                    $line['product']->save();
                }
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => $status,
                'user_id' => $adminUserId,
                'note' => 'Panel üzerinden oluşturuldu',
            ]);

            return $order->fresh(['items', 'customer']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomer(array $data): ?Customer
    {
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        if ($email === '') {
            return null;
        }

        $customer = Customer::query()->where('email', $email)->first();

        if ($customer) {
            $customer->fill([
                'first_name' => $data['first_name'] ?? $customer->first_name,
                'last_name' => $data['last_name'] ?? $customer->last_name,
                'phone' => $data['phone'] ?? $customer->phone,
            ])->save();

            return $customer;
        }

        return Customer::query()->create([
            'email' => $email,
            'first_name' => $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
            'password' => str()->password(16),
        ]);
    }
}
