<?php

declare(strict_types=1);

namespace Tests\Feature\DataModel;

use App\Enums\OrderStatus;
use App\Models\BulkQuote;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentCallback;
use App\Models\Product;
use App\Models\StockReservation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_keep_the_address_captured_at_checkout(): void
    {
        $customer = Customer::factory()->create(['first_name' => 'Ayşe', 'last_name' => 'Yılmaz']);
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'billing_address' => ['first_name' => 'Mehmet', 'last_name' => 'Demir'],
        ]);

        $customer->update(['first_name' => 'Zeynep']);

        $this->assertSame('Mehmet Demir', $order->fresh()->customerName());
    }

    public function test_order_customer_name_falls_back_to_the_account(): void
    {
        $customer = Customer::factory()->create(['first_name' => 'Ayşe', 'last_name' => 'Yılmaz']);
        $order = Order::factory()->create(['customer_id' => $customer->id, 'billing_address' => []]);

        $this->assertSame('Ayşe Yılmaz', $order->fresh()->customerName());
    }

    public function test_guest_orders_report_a_placeholder_name(): void
    {
        $order = Order::factory()->guest()->create(['billing_address' => []]);

        $this->assertSame('—', $order->fresh()->customerName());
    }

    /**
     * Ortak Panel'e "tahsilat yapildi" bilgisi bu kurala gore gider.
     */
    public function test_cash_on_delivery_orders_are_never_marked_as_collected(): void
    {
        $online = Order::factory()->paid()->create(['payment_method' => 'paytr']);
        $cash = Order::factory()->paid()->create(['payment_method' => 'cod']);
        $unpaid = Order::factory()->create(['payment_method' => 'paytr']);

        $this->assertTrue($online->paymentCollected());
        $this->assertFalse($cash->paymentCollected());
        $this->assertFalse($unpaid->paymentCollected());
    }

    public function test_order_items_survive_product_deletion(): void
    {
        $product = Product::factory()->create(['name' => 'Sanayi Vantilatörü', 'sku' => 'KG-1001']);
        $order = Order::factory()->create();
        OrderItem::factory()->forProduct($product, 2)->create(['order_id' => $order->id]);

        $product->forceDelete();

        $item = $order->items()->first();
        $this->assertNotNull($item);
        $this->assertNull($item->product_id);
        $this->assertSame('Sanayi Vantilatörü', $item->name);
        $this->assertSame('KG-1001', $item->sku);
    }

    public function test_order_status_history_records_transitions(): void
    {
        $order = Order::factory()->create();

        $order->statusHistory()->create([
            'from_status' => OrderStatus::Pending->value,
            'to_status' => OrderStatus::Processing->value,
        ]);

        $this->assertCount(1, $order->statusHistory()->get());
    }

    public function test_customers_expose_a_default_address_per_type(): void
    {
        $customer = Customer::factory()->create();
        CustomerAddress::factory()->create(['customer_id' => $customer->id, 'is_default' => false]);
        $preferred = CustomerAddress::factory()->create(['customer_id' => $customer->id, 'is_default' => true]);

        $this->assertSame($preferred->id, $customer->defaultAddress('shipping')?->id);
        $this->assertNull($customer->defaultAddress('billing'));
    }

    public function test_cart_totals_are_derived_from_its_items(): void
    {
        $cart = Cart::query()->create(['token' => Str::random(32)]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => Product::factory()->create()->id,
            'quantity' => 2,
            'unit_price' => 1250.50,
        ]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => Product::factory()->create()->id,
            'quantity' => 1,
            'unit_price' => 499.00,
        ]);

        $cart->load('items');

        $this->assertSame(3, $cart->itemCount());
        $this->assertSame(3000.00, $cart->subtotal());
    }

    public function test_the_same_product_cannot_be_added_to_a_cart_twice(): void
    {
        $cart = Cart::query()->create(['token' => Str::random(32)]);
        $product = Product::factory()->create();

        CartItem::query()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->expectException(QueryException::class);

        CartItem::query()->create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1]);
    }

    public function test_stock_reservations_expire_and_can_be_released(): void
    {
        $product = Product::factory()->create();

        $active = StockReservation::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'expires_at' => now()->addMinutes(20),
        ]);
        $expired = StockReservation::query()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'expires_at' => now()->subMinute(),
        ]);
        StockReservation::query()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'released_at' => now(),
        ]);

        $this->assertSame([$active->id], StockReservation::query()->active()->pluck('id')->all());
        $this->assertSame([$expired->id], StockReservation::query()->expired()->pluck('id')->all());
    }

    public function test_a_payment_callback_can_only_be_processed_once(): void
    {
        PaymentCallback::query()->create([
            'gateway' => 'paytr',
            'reference' => 'KG100001',
            'signature' => 'abc123',
            'signature_valid' => true,
            'processed_at' => now(),
        ]);

        $this->assertTrue(PaymentCallback::alreadyProcessed('paytr', 'KG100001', 'abc123'));
        $this->assertFalse(PaymentCallback::alreadyProcessed('paytr', 'KG100001', 'different'));

        $this->expectException(QueryException::class);

        PaymentCallback::query()->create([
            'gateway' => 'paytr',
            'reference' => 'KG100001',
            'signature' => 'abc123',
        ]);
    }

    public function test_payments_record_whether_they_were_a_dry_run(): void
    {
        $order = Order::factory()->create();
        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => 'paytr',
            'amount' => 1250.00,
            'was_dry_run' => true,
        ]);

        $this->assertTrue($payment->was_dry_run);
        $this->assertFalse($payment->status->isSettled());
    }

    public function test_coupon_usability_respects_its_window_and_limit(): void
    {
        $active = Coupon::query()->create(['code' => 'AKTIF10', 'type' => 'percent', 'amount' => 10]);
        $expired = Coupon::query()->create(['code' => 'GECMIS', 'expires_at' => now()->subDay()]);
        $future = Coupon::query()->create(['code' => 'GELECEK', 'starts_at' => now()->addDay()]);
        $disabled = Coupon::query()->create(['code' => 'KAPALI', 'is_active' => false]);
        $exhausted = Coupon::query()->create(['code' => 'BITTI', 'usage_limit' => 1]);
        $exhausted->forceFill(['used_count' => 1])->save();

        $this->assertTrue($active->isUsable());
        $this->assertFalse($expired->isUsable());
        $this->assertFalse($future->isUsable());
        $this->assertFalse($disabled->isUsable());
        $this->assertFalse($exhausted->fresh()->isUsable());
    }

    public function test_bulk_quote_references_keep_the_legacy_format(): void
    {
        $expectedPrefix = 'TKL-'.now()->format('Ymd');

        $first = BulkQuote::nextReference();
        BulkQuote::query()->create([
            'reference' => $first,
            'name' => 'Test Firma',
            'phone' => '05001112233',
            'email' => 'teklif@example.com',
            'quantity' => 25,
        ]);
        $second = BulkQuote::nextReference();

        $this->assertSame($expectedPrefix.'-0001', $first);
        $this->assertSame($expectedPrefix.'-0002', $second);
    }
}
