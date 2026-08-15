<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;

class CommerceImporter
{
    /** @var array<int, int> */
    private array $customerMap = [];

    public function import(WordPressDump $dump, ImportReport $report): void
    {
        $this->importCustomers($dump, $report);
        $this->importCoupons($dump, $report);
        $this->importOrders($dump, $report);
    }

    private function importCustomers(WordPressDump $dump, ImportReport $report): void
    {
        $wantedRoles = (array) config('kosar.import.customer_roles', ['customer']);

        foreach ($dump->users as $id => $user) {
            $caps = [];
            foreach ($dump->userMeta[(int) $id] ?? [] as $key => $value) {
                if (str_ends_with((string) $key, 'capabilities')) {
                    $parsed = WordPressDump::maybeUnserialize($value);
                    $caps = is_array($parsed) ? array_keys($parsed) : [];

                    break;
                }
            }

            if (array_intersect($caps, $wantedRoles) === []) {
                $report->bump('customers', 'skipped');

                continue;
            }

            $email = strtolower((string) ($user['user_email'] ?? ''));

            if ($email === '') {
                $report->bump('customers', 'skipped');

                continue;
            }

            $customer = Customer::query()->where('legacy_wp_id', (int) $id)->first()
                ?? Customer::query()->where('email', $email)->first();

            $payload = [
                'email' => $email,
                'first_name' => $dump->userMeta((int) $id, 'first_name') ?: $dump->userMeta((int) $id, 'billing_first_name'),
                'last_name' => $dump->userMeta((int) $id, 'last_name') ?: $dump->userMeta((int) $id, 'billing_last_name'),
                'phone' => $dump->userMeta((int) $id, 'billing_phone'),
                'is_active' => true,
                'legacy_wp_id' => (int) $id,
            ];

            if ($customer === null) {
                $customer = Customer::query()->create($payload);
                $action = 'created';
            } else {
                $customer->fill($payload)->save();
                $action = 'updated';
            }

            $customer->forceFill([
                'legacy_password_hash' => $user['user_pass'] ?? null,
                'password_needs_rehash' => true,
                'password' => null,
            ])->save();

            $this->syncAddress($customer, $dump, (int) $id, CustomerAddress::TYPE_BILLING);
            $this->syncAddress($customer, $dump, (int) $id, CustomerAddress::TYPE_SHIPPING);

            $this->customerMap[(int) $id] = $customer->id;
            $report->bump('customers', $action);
        }
    }

    private function syncAddress(Customer $customer, WordPressDump $dump, int $userId, string $type): void
    {
        $prefix = $type === CustomerAddress::TYPE_BILLING ? 'billing_' : 'shipping_';
        $line1 = $dump->userMeta($userId, $prefix.'address_1');

        if (blank($line1) && blank($dump->userMeta($userId, $prefix.'city'))) {
            return;
        }

        CustomerAddress::query()->updateOrCreate(
            ['customer_id' => $customer->id, 'type' => $type],
            [
                'first_name' => $dump->userMeta($userId, $prefix.'first_name'),
                'last_name' => $dump->userMeta($userId, $prefix.'last_name'),
                'company' => $dump->userMeta($userId, $prefix.'company'),
                'address_line_1' => $line1,
                'address_line_2' => $dump->userMeta($userId, $prefix.'address_2'),
                'city' => $dump->userMeta($userId, $prefix.'city'),
                'district' => $dump->userMeta($userId, $prefix.'state'),
                'postcode' => $dump->userMeta($userId, $prefix.'postcode'),
                'country' => substr((string) ($dump->userMeta($userId, $prefix.'country') ?: 'TR'), 0, 2),
                'phone' => $dump->userMeta($userId, $prefix.'phone'),
                'email' => $dump->userMeta($userId, $prefix.'email') ?: $customer->email,
                'is_default' => true,
            ],
        );
    }

    private function importCoupons(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->postsOf('shop_coupon', ['publish', 'draft']) as $post) {
            $id = (int) $post['ID'];
            $discountType = $dump->meta($id, 'discount_type') ?: 'percent';
            $type = match ($discountType) {
                'fixed_cart' => 'fixed_cart',
                'fixed_product' => 'fixed_product',
                default => 'percent',
            };

            Coupon::query()->updateOrCreate(
                ['legacy_wp_id' => $id],
                [
                    'code' => strtoupper((string) $post['post_title']),
                    'description' => $post['post_excerpt'] ?: null,
                    'type' => $type,
                    'amount' => (float) ($dump->meta($id, 'coupon_amount') ?: 0),
                    'minimum_total' => $this->nullableFloat($dump->meta($id, 'minimum_amount')),
                    'usage_limit' => $this->nullableInt($dump->meta($id, 'usage_limit')),
                    'is_active' => $post['post_status'] === 'publish',
                    'expires_at' => $dump->meta($id, 'date_expires') ?: null,
                    'grants_free_shipping' => $dump->meta($id, 'free_shipping') === 'yes',
                ],
            );
            $report->bump('coupons');
        }
    }

    private function importOrders(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->orders as $order) {
            $id = (int) ($order['id'] ?? 0);
            $status = OrderStatus::fromLegacy((string) ($order['status'] ?? 'pending'));
            $customerWp = (int) ($order['customer_id'] ?? 0);

            $addresses = $dump->orderAddresses[$id] ?? [];
            $billing = $this->addressFromHpos($addresses, 'billing');
            $shipping = $this->addressFromHpos($addresses, 'shipping') ?: $billing;

            $row = Order::query()->updateOrCreate(
                ['legacy_wp_id' => $id],
                [
                    'number' => (string) $id,
                    'customer_id' => $this->customerMap[$customerWp] ?? null,
                    'status' => $status,
                    'currency' => $order['currency'] ?? 'TRY',
                    'grand_total' => (float) ($order['total_amount'] ?? 0),
                    'tax_total' => (float) ($order['tax_amount'] ?? 0),
                    'items_subtotal' => (float) ($order['total_amount'] ?? 0),
                    'payment_method' => $this->mapPayment((string) ($order['payment_method'] ?? '')),
                    'payment_method_title' => $order['payment_method_title'] ?? null,
                    'paid_at' => $status === OrderStatus::Processing || $status === OrderStatus::Completed
                        ? WordPressDump::datetime($order['date_created_gmt'] ?? null)
                        : null,
                    'billing_address' => $billing,
                    'shipping_address' => $shipping,
                    'customer_note' => $order['customer_note'] ?? null,
                    'created_via' => 'import',
                    'ip_address' => $order['ip_address'] ?? null,
                    'user_agent' => isset($order['user_agent']) ? mb_substr((string) $order['user_agent'], 0, 500) : null,
                    'placed_at' => WordPressDump::datetime($order['date_created_gmt'] ?? null) ?? now(),
                    'is_free_shipping' => true,
                ],
            );

            $row->items()->delete();

            foreach ($dump->orderItems[$id] ?? [] as $item) {
                if (($item['order_item_type'] ?? 'line_item') !== 'line_item') {
                    continue;
                }

                $itemId = (int) ($item['order_item_id'] ?? 0);
                $meta = $dump->orderItemMeta[$itemId] ?? [];
                $productWp = (int) ($meta['_product_id'] ?? 0);
                $qty = max(1, (int) ($meta['_qty'] ?? 1));
                $line = (float) ($meta['_line_total'] ?? 0);

                $row->items()->create([
                    'product_id' => Product::query()->where('legacy_wp_id', $productWp)->value('id'),
                    'name' => (string) ($item['order_item_name'] ?? 'Kalem'),
                    'sku' => $meta['_sku'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $qty > 0 ? round($line / $qty, 2) : $line,
                    'subtotal' => $line,
                    'total' => $line,
                ]);
            }

            $report->bump('orders', $row->wasRecentlyCreated ? 'created' : 'updated');
        }
    }

    /**
     * @param  list<array<string, mixed>>  $addresses
     * @return array<string, mixed>
     */
    private function addressFromHpos(array $addresses, string $type): array
    {
        foreach ($addresses as $row) {
            if (($row['address_type'] ?? '') !== $type) {
                continue;
            }

            return [
                'first_name' => $row['first_name'] ?? '',
                'last_name' => $row['last_name'] ?? '',
                'company' => $row['company'] ?? '',
                'address_line_1' => $row['address_1'] ?? '',
                'address_line_2' => $row['address_2'] ?? '',
                'city' => $row['city'] ?? '',
                'district' => $row['state'] ?? '',
                'postcode' => $row['postcode'] ?? '',
                'country' => substr((string) ($row['country'] ?? 'TR'), 0, 2),
                'phone' => $row['phone'] ?? '',
                'email' => $row['email'] ?? '',
            ];
        }

        return [];
    }

    private function mapPayment(string $method): string
    {
        return match ($method) {
            'paytr_payment_gateway' => 'paytr',
            'paytr_eft' => 'paytr_eft',
            default => $method !== '' ? $method : 'paytr',
        };
    }

    private function nullableFloat(?string $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }

    private function nullableInt(?string $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
