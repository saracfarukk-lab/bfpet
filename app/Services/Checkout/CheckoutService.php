<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\Cart\CartManager;
use App\Services\Customers\CreditAccount;
use App\Services\Orders\OrderStatusChanger;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private readonly CartManager $carts,
        private readonly StockService $stock,
        private readonly CouponApplier $coupons,
        private readonly CreditAccount $credit,
        private readonly OrderStatusChanger $statuses,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function place(Cart $cart, array $payload, ?Customer $customer, string $ip, string $userAgent): Order
    {
        $cart->loadMissing(['items.product', 'items.variation']);

        if ($cart->items->isEmpty()) {
            throw new CartException('Sepetiniz boş.');
        }

        $order = DB::transaction(function () use ($cart, $payload, $customer, $ip, $userAgent): Order {
            $this->assertItemsStillPurchasable($cart);
            $this->carts->reprice($cart, $customer);

            $totals = $this->carts->totals($cart);

            if ($totals->couponError !== null) {
                throw new CartException($totals->couponError);
            }

            $shipping = $payload['shipping'] ?? $payload['billing'];
            $same = (bool) ($payload['ship_to_billing'] ?? true);

            $method = PaymentMethod::from((string) $payload['payment_method']);

            if ($method->isOnAccount()) {
                $this->assertCreditAvailable($customer, (float) $totals->grand);
            }

            $order = Order::query()->create([
                'number' => Order::nextNumber(),
                'customer_id' => $customer?->id,
                'status' => 'pending',
                'currency' => config('kosar.site.currency'),
                'items_subtotal' => $totals->subtotal,
                'discount_total' => $totals->discount,
                'shipping_total' => $totals->shipping,
                'tax_total' => $totals->tax,
                'grand_total' => $totals->grand,
                'coupon_code' => $totals->couponCode,
                'payment_method' => $method->value,
                'payment_method_title' => $method->title(),
                'installment_count' => $totals->installments,
                'shipping_method' => $totals->freeShipping ? 'free_shipping' : 'flat',
                'shipping_method_title' => $totals->freeShipping
                    ? (string) config('kosar.shipping.free_shipping_label')
                    : 'Standart kargo',
                'is_free_shipping' => $totals->freeShipping,
                'billing_address' => $this->snapshot($payload['billing']),
                'shipping_address' => $this->snapshot($same ? $payload['billing'] : $shipping),
                'is_corporate' => (bool) ($payload['is_corporate'] ?? false),
                'company_title' => $payload['company_title'] ?? null,
                'tax_office' => $payload['tax_office'] ?? null,
                'tax_number' => $payload['tax_number'] ?? null,
                'invoice_address' => $payload['invoice_address'] ?? null,
                'customer_note' => $payload['customer_note'] ?? null,
                'created_via' => 'checkout',
                'ip_address' => $ip,
                'user_agent' => substr($userAgent, 0, 500),
                'placed_at' => now(),
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_variation_id' => $item->product_variation_id,
                    'name' => $item->variation
                        ? $item->product?->name.' · '.$item->variation->label()
                        : (string) $item->product?->name,
                    'sku' => $item->variation?->sku ?: $item->product?->sku,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->lineTotal(),
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'total' => $item->lineTotal(),
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Sipariş vitrinden oluşturuldu.',
            ]);

            $order->load('items');
            $this->stock->reserveForOrder($order);

            if ($totals->couponCode !== null) {
                $coupon = $this->coupons->evaluate($totals->couponCode, $totals->subtotal, $customer)['coupon'];
                if ($coupon !== null) {
                    $this->coupons->incrementUsage($coupon);
                }
            }

            $this->maybeStoreAddresses($customer, $payload, $same);
            $this->carts->clear();

            return $order->load(['items', 'customer']);
        });

        if ($order->payment_method === PaymentMethod::OnAccount->value) {
            // Cari siparis odeme beklemez: dogrudan hazirlaniyor durumuna gecer,
            // stok dusulur ve bildirimler tetiklenir. Tahsilat sonradan isaretlenir.
            $order = $this->statuses->change($order, OrderStatus::Processing, null, 'Cari hesaba yazıldı.');
        }

        return $order;
    }

    private function assertCreditAvailable(?Customer $customer, float $amount): void
    {
        if ($customer === null) {
            throw new CartException('Cari hesaba yazmak için bayi hesabınızla giriş yapın.');
        }

        // Ayni bayinin es zamanli iki siparisinin limiti birlikte asmasini engelle.
        $locked = Customer::query()->lockForUpdate()->find($customer->id) ?? $customer;

        if (! $this->credit->hasAccount($locked)) {
            throw new CartException('Hesabınız için cari limit tanımlı değil.');
        }

        if (! $this->credit->canCover($locked, $amount)) {
            $available = number_format($this->credit->available($locked), 2, ',', '.');

            throw new CartException("Sipariş tutarı cari limitinizi aşıyor. Kullanılabilir limit: {$available} TL.");
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function maybeStoreAddresses(?Customer $customer, array $payload, bool $same): void
    {
        if ($customer === null) {
            return;
        }

        $this->upsertAddress($customer, 'billing', $payload['billing']);
        $this->upsertAddress($customer, 'shipping', $same ? $payload['billing'] : ($payload['shipping'] ?? $payload['billing']));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsertAddress(Customer $customer, string $type, array $data): void
    {
        $address = $customer->addresses()->where('type', $type)->where('is_default', true)->first()
            ?? $customer->addresses()->where('type', $type)->first();

        $fields = [
            'type' => $type,
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'company' => $data['company'] ?? null,
            'address_line_1' => $data['address_line_1'] ?? null,
            'address_line_2' => $data['address_line_2'] ?? null,
            'district' => $data['district'] ?? null,
            'city' => $data['city'] ?? null,
            'postcode' => $data['postcode'] ?? null,
            'country' => $data['country'] ?? 'TR',
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? $customer->email,
            'is_default' => true,
        ];

        if ($address === null) {
            $customer->addresses()->create($fields);

            return;
        }

        $address->update($fields);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    private function snapshot(array $data): array
    {
        return [
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'company' => $data['company'] ?? null,
            'address_line_1' => $data['address_line_1'] ?? null,
            'address_line_2' => $data['address_line_2'] ?? null,
            'district' => $data['district'] ?? null,
            'city' => $data['city'] ?? null,
            'postcode' => $data['postcode'] ?? null,
            'country' => $data['country'] ?? 'TR',
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
        ];
    }

    private function assertItemsStillPurchasable(Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $product = $item->product;

            if ($product === null || ! $product->isPurchasable()) {
                throw new CartException(($item->product?->name ?? 'Bir ürün').' artık satılmıyor. Sepeti güncelleyin.');
            }

            if (! $this->stock->canFulfill($product, $item->quantity, $item->product_variation_id)) {
                throw new CartException("{$product->name} için yeterli stok yok.");
            }
        }
    }
}
