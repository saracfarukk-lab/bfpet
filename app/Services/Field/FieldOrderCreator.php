<?php

declare(strict_types=1);

namespace App\Services\Field;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockStatus;
use App\Exceptions\CartException;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Services\Customers\CreditAccount;
use App\Services\Orders\OrderStatusChanger;
use App\Services\Pricing\DealerPricing;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;

/**
 * Sahada müşteri adına sipariş oluşturur. Fiyat her zaman sunucuda, müşterinin
 * bayi fiyatından hesaplanır; telefondan gelen tutara güvenilmez.
 */
class FieldOrderCreator
{
    public function __construct(
        private readonly DealerPricing $pricing,
        private readonly StockService $stock,
        private readonly CreditAccount $credit,
        private readonly OrderStatusChanger $statuses,
    ) {}

    /**
     * @param  array<string, int>  $quantities  "ürünId-varyasyonId" => adet (varyasyon yoksa 0)
     */
    public function create(
        Customer $customer,
        User $user,
        array $quantities,
        PaymentMethod $method,
        string $token,
        ?string $note = null,
    ): Order {
        if (! $customer->is_active || ! $customer->isApproved()) {
            throw new CartException('Bu cari onaylı olmadığı için sipariş alınamaz.');
        }

        return DB::transaction(function () use ($customer, $user, $quantities, $method, $token, $note): Order {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            $existing = Order::query()->withTrashed()->where('client_token', $token)->first();

            if ($existing !== null) {
                if ($existing->customer_id !== $customer->id || $existing->created_by_user_id !== $user->id) {
                    throw new CartException('Sipariş kaydedilemedi. Sayfayı yenileyip tekrar deneyin.');
                }

                return $existing;
            }

            $lines = $this->lines($customer, $quantities);
            $total = round(array_sum(array_column($lines, 'total')), 2);

            if ($method->isOnAccount()) {
                $this->assertCredit($customer, $total);
            }

            $billing = $this->address($customer, CustomerAddress::TYPE_BILLING);
            $shipping = $this->address($customer, CustomerAddress::TYPE_SHIPPING);

            $order = Order::query()->create([
                'number' => Order::nextNumber(),
                'customer_id' => $customer->id,
                'status' => OrderStatus::Pending,
                'currency' => config('kosar.site.currency', 'TRY'),
                'items_subtotal' => $total,
                'tax_total' => round(array_sum(array_column($lines, 'tax')), 2),
                'grand_total' => $total,
                'payment_method' => $method->value,
                'payment_method_title' => $method->title(),
                'shipping_method' => 'free_shipping',
                'shipping_method_title' => (string) config('kosar.shipping.free_shipping_label'),
                'is_free_shipping' => true,
                'billing_address' => $billing,
                'shipping_address' => $shipping,
                'is_corporate' => filled($customer->tax_number),
                'company_title' => $customer->company_name,
                'tax_office' => $customer->tax_office,
                'tax_number' => $customer->tax_number,
                'customer_note' => $note,
                'created_via' => 'field',
                'created_by_user_id' => $user->id,
                'client_token' => $token,
                'placed_at' => now(),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_variation_id' => $line['variation']?->id,
                    'name' => $line['name'],
                    'sku' => $line['variation']?->sku ?: $line['product']->sku,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['price'],
                    'subtotal' => $line['total'],
                    'total' => $line['total'],
                    'tax_total' => $line['tax'],
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Pending,
                'user_id' => $user->id,
                'note' => 'Sahada oluşturuldu: '.$user->name,
            ]);

            // Cari sipariş hemen hazırlanır; tahsilatlı sipariş ofisin kontrolü
            // için "Beklemede" açılır. İkisi de stoktan düşer.
            return $this->statuses->change(
                $order,
                $method->isOnAccount() ? OrderStatus::Processing : OrderStatus::OnHold,
                $user,
                $method->isOnAccount() ? 'Cari hesaba yazıldı.' : 'Tahsilat bekleniyor.',
            );
        });
    }

    /**
     * @param  array<string, int>  $quantities
     * @return list<array{product: Product, variation: ?ProductVariation, name: string, quantity: int, price: float, total: float, tax: float}>
     */
    private function lines(Customer $customer, array $quantities): array
    {
        $wanted = [];

        foreach ($quantities as $key => $quantity) {
            if ((int) $quantity > 0 && preg_match('/^(\d+)-(\d+)$/', (string) $key, $m) === 1) {
                $wanted[] = [(int) $m[1], (int) $m[2], (int) $quantity];
            }
        }

        if ($wanted === []) {
            throw new CartException('Siparişe en az bir ürün ekleyin.');
        }

        $products = Product::query()
            ->visibleInCatalog()
            ->lockForUpdate()
            ->with('variations')
            ->whereKey(array_column($wanted, 0))
            ->get()
            ->keyBy('id');

        $this->pricing->warm($customer, $products->modelKeys());
        $lines = [];

        foreach ($wanted as [$productId, $variationId, $quantity]) {
            $product = $products->get($productId);

            if ($product === null) {
                throw new CartException('Listedeki bir ürün artık satışta değil. Sayfayı yenileyin.');
            }

            $variation = null;

            if ($product->type->hasVariations()) {
                $variation = $product->variations->firstWhere('id', $variationId);

                if ($variation === null || ! $variation->is_active) {
                    throw new CartException("{$product->name}: seçilen çeşit artık satışta değil.");
                }
            }

            $name = $variation !== null && $variation->label() !== ''
                ? $product->name.' · '.$variation->label()
                : $product->name;

            $status = $variation?->stock_status ?? $product->stock_status;

            if (! $product->allow_backorders && $status === StockStatus::OutOfStock) {
                throw new CartException("{$name}: stokta yok.");
            }

            if (! $this->stock->canFulfill($product, $quantity, $variation?->id)) {
                $available = $this->stock->available($product, $variation?->id);

                throw new CartException("{$name}: en fazla {$available} adet alınabilir.");
            }

            $price = $this->pricing->unitPrice($product, $variation, $customer);

            if ($price === null || $price <= 0) {
                throw new CartException("{$name}: fiyatı tanımlı değil.");
            }

            $total = round($price * $quantity, 2);
            $rate = (float) $product->tax_rate;

            $lines[] = [
                'product' => $product,
                'variation' => $variation,
                'name' => $name,
                'quantity' => $quantity,
                'price' => $price,
                'total' => $total,
                'tax' => config('kosar.checkout.vat_included', true) ? round($total * $rate / (100 + $rate), 2) : 0.0,
            ];
        }

        return $lines;
    }

    private function assertCredit(Customer $customer, float $total): void
    {
        if (! $this->credit->hasAccount($customer)) {
            throw new CartException('Bu cari için limit tanımlı değil. Tahsilatlı sipariş alın.');
        }

        if (! $this->credit->canCover($customer, $total)) {
            $available = number_format($this->credit->available($customer), 2, ',', '.');

            throw new CartException("Sipariş tutarı cari limiti aşıyor. Kullanılabilir limit: {$available} TL.");
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function address(Customer $customer, string $type): array
    {
        $address = $customer->defaultAddress($type) ?? $customer->addresses()->orderByDesc('is_default')->first();

        return [
            ...($address?->toSnapshot() ?? ['country' => 'TR']),
            'first_name' => $address?->first_name ?? $customer->first_name,
            'last_name' => $address?->last_name ?? $customer->last_name,
            'company' => $address?->company ?? $customer->company_name,
            'phone' => $address?->phone ?? $customer->phone,
            'email' => $customer->contactEmail(),
        ];
    }
}
