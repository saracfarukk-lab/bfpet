<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Services\Cart\QuickOrder;
use App\Services\Customers\CreditAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B2bOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_on_account_option_is_only_offered_to_dealers_with_a_credit_limit(): void
    {
        $product = Product::factory()->priced(1000)->create(['stock_quantity' => 10]);

        $plain = Customer::factory()->create(['credit_limit' => 0]);
        $this->actingAs($plain, 'customer')->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($plain, 'customer')->get('/odeme/')
            ->assertOk()
            ->assertDontSee('value="on_account"', false);

        $this->actingAs($plain, 'customer')
            ->post(route('checkout.store'), $this->checkoutPayload('on_account'))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_dealer_can_place_an_on_account_order_within_the_limit(): void
    {
        $product = Product::factory()->priced(1000)->create(['stock_quantity' => 10]);
        $dealer = Customer::factory()->create(['credit_limit' => 50000]);

        $this->actingAs($dealer, 'customer')->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);
        $this->actingAs($dealer, 'customer')->get('/odeme/')
            ->assertOk()
            ->assertSee('value="on_account"', false)
            ->assertSee('Kullanılabilir limit', false);

        $this->actingAs($dealer, 'customer')
            ->post(route('checkout.store'), $this->checkoutPayload('on_account'))
            ->assertRedirect(route('checkout.thanks'));

        $order = Order::query()->sole();
        $this->assertSame('on_account', $order->payment_method);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertNull($order->paid_at);
        $this->assertSame(7, (int) $product->fresh()->stock_quantity);

        $credit = app(CreditAccount::class);
        $this->assertEqualsWithDelta((float) $order->grand_total, $credit->used($dealer), 0.001);
        $this->assertEqualsWithDelta(50000 - (float) $order->grand_total, $credit->available($dealer), 0.001);

        // Cari siparis icin online odeme ekrani acilmaz.
        $this->actingAs($dealer, 'customer')
            ->get(route('checkout.pay', $order))
            ->assertRedirect(route('checkout.thanks'));
    }

    public function test_on_account_order_over_the_available_limit_is_rejected(): void
    {
        $product = Product::factory()->priced(1000)->create(['stock_quantity' => 10]);
        $dealer = Customer::factory()->create(['credit_limit' => 1500]);

        // Daha once tahsil edilmemis 1000 TL'lik cari siparis limiti kullaniyor.
        Order::factory()->create([
            'customer_id' => $dealer->id,
            'payment_method' => 'on_account',
            'status' => OrderStatus::Processing,
            'grand_total' => 1000,
            'paid_at' => null,
        ]);

        $this->actingAs($dealer, 'customer')->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($dealer, 'customer')
            ->post(route('checkout.store'), $this->checkoutPayload('on_account'))
            ->assertRedirect('/sepet/')
            ->assertSessionHasErrors('cart');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(10, (int) $product->fresh()->stock_quantity);
    }

    public function test_paid_and_cancelled_on_account_orders_do_not_use_the_limit(): void
    {
        $dealer = Customer::factory()->create(['credit_limit' => 5000]);

        Order::factory()->create([
            'customer_id' => $dealer->id, 'payment_method' => 'on_account',
            'status' => OrderStatus::Completed, 'grand_total' => 2000, 'paid_at' => now(),
        ]);
        Order::factory()->create([
            'customer_id' => $dealer->id, 'payment_method' => 'on_account',
            'status' => OrderStatus::Cancelled, 'grand_total' => 2000, 'paid_at' => null,
        ]);
        Order::factory()->create([
            'customer_id' => $dealer->id, 'payment_method' => 'paytr',
            'status' => OrderStatus::Processing, 'grand_total' => 2000, 'paid_at' => null,
        ]);
        Order::factory()->create([
            'customer_id' => $dealer->id, 'payment_method' => 'on_account',
            'status' => OrderStatus::Processing, 'grand_total' => 1200, 'paid_at' => null,
        ]);

        $summary = app(CreditAccount::class)->summary($dealer);

        $this->assertEqualsWithDelta(1200, $summary['used'], 0.001);
        $this->assertEqualsWithDelta(3800, $summary['available'], 0.001);
    }

    public function test_admin_sets_credit_limit_and_marks_on_account_order_paid(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $dealer = Customer::factory()->create(['credit_limit' => 0]);

        $this->actingAs($admin)
            ->put(route('admin.customers.credit-limit', $dealer), ['credit_limit' => '25000'])
            ->assertRedirect();
        $this->assertEqualsWithDelta(25000, (float) $dealer->fresh()->credit_limit, 0.001);

        $order = Order::factory()->create([
            'customer_id' => $dealer->id, 'payment_method' => 'on_account',
            'status' => OrderStatus::Processing, 'grand_total' => 4000, 'paid_at' => null,
        ]);
        $this->assertEqualsWithDelta(21000, app(CreditAccount::class)->available($dealer->fresh()), 0.001);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Cari tahsilat alındı', false);

        $this->actingAs($admin)
            ->post(route('admin.orders.on-account-paid', $order))
            ->assertRedirect();

        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertEqualsWithDelta(25000, app(CreditAccount::class)->available($dealer->fresh()), 0.001);
    }

    public function test_dashboard_shows_credit_summary_for_dealers(): void
    {
        $dealer = Customer::factory()->create(['credit_limit' => 10000]);

        $this->actingAs($dealer, 'customer')->get(route('account.show'))
            ->assertOk()
            ->assertSee('Kullanılabilir limit', false)
            ->assertSee('Hızlı sipariş', false);
    }

    public function test_quick_order_parses_codes_and_quantities(): void
    {
        $rows = app(QuickOrder::class)->parse("BF-1 12\nbf-2;3\n\nBF-3\tx\nBF-4");

        $this->assertSame([
            ['code' => 'BF-1', 'quantity' => 12, 'line' => 1],
            ['code' => 'bf-2', 'quantity' => 3, 'line' => 2],
            ['code' => 'BF-3', 'quantity' => 0, 'line' => 4],
            ['code' => 'BF-4', 'quantity' => 1, 'line' => 5],
        ], $rows);
    }

    public function test_quick_order_adds_products_and_variations_by_code_and_reports_misses(): void
    {
        $dealer = Customer::factory()->create();
        $simple = Product::factory()->priced(100)->create(['sku' => 'BF-100', 'stock_quantity' => 50]);
        $variable = Product::factory()->variable()->create();
        $variation = ProductVariation::factory()->create([
            'product_id' => $variable->id,
            'sku' => 'BF-200-RED',
            'regular_price' => 150,
        ]);
        Product::factory()->draft()->priced(100)->create(['sku' => 'BF-DRAFT']);

        $this->actingAs($dealer, 'customer')
            ->post(route('account.quick-order.store'), [
                'rows' => [
                    ['code' => 'bf-100', 'quantity' => 4],
                    ['code' => '', 'quantity' => 1],
                ],
                'lines' => "BF-200-RED 2\nBF-100 1\nYOK-999 5\nBF-DRAFT 1",
            ])
            ->assertRedirect('/sepet/')
            ->assertSessionHas('quick_order_errors', fn (array $errors): bool => collect($errors)->pluck('code')->sort()->values()->all() === ['BF-DRAFT', 'YOK-999']);

        $this->assertSame(5, (int) CartItem::query()->where('product_id', $simple->id)->value('quantity'));
        $this->assertSame(2, (int) CartItem::query()->where('product_variation_id', $variation->id)->value('quantity'));
    }

    public function test_quick_order_with_no_valid_codes_stays_on_the_form(): void
    {
        $dealer = Customer::factory()->create();

        $this->actingAs($dealer, 'customer')->get(route('account.quick-order'))->assertOk()->assertSee('Hızlı sipariş', false);

        $this->actingAs($dealer, 'customer')
            ->from(route('account.quick-order'))
            ->post(route('account.quick-order.store'), ['lines' => 'YOK-1 2'])
            ->assertRedirect(route('account.quick-order'))
            ->assertSessionHasErrors('lines');

        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_quick_order_requires_login(): void
    {
        $this->post(route('account.quick-order.store'), ['lines' => 'BF-1 1'])->assertRedirect();
        $this->assertSame(0, CartItem::query()->count());
    }

    public function test_dealer_can_repeat_a_previous_order(): void
    {
        $dealer = Customer::factory()->create();
        $active = Product::factory()->priced(200)->create(['stock_quantity' => 20]);
        $retired = Product::factory()->draft()->priced(300)->create();

        $order = Order::factory()->create(['customer_id' => $dealer->id]);
        $order->items()->create([
            'product_id' => $active->id, 'name' => $active->name, 'sku' => $active->sku,
            'quantity' => 6, 'unit_price' => 180, 'subtotal' => 1080, 'discount_total' => 0, 'tax_total' => 0, 'total' => 1080,
        ]);
        $order->items()->create([
            'product_id' => $retired->id, 'name' => $retired->name, 'sku' => $retired->sku,
            'quantity' => 1, 'unit_price' => 300, 'subtotal' => 300, 'discount_total' => 0, 'tax_total' => 0, 'total' => 300,
        ]);

        $this->actingAs($dealer, 'customer')->get(route('account.orders.show', $order->number))
            ->assertOk()
            ->assertSee('Bu siparişi tekrarla', false);

        $this->actingAs($dealer, 'customer')
            ->post(route('account.orders.reorder', $order->number))
            ->assertRedirect('/sepet/')
            ->assertSessionHas('quick_order_errors', fn (array $errors): bool => count($errors) === 1);

        $item = CartItem::query()->sole();
        $this->assertSame($active->id, (int) $item->product_id);
        $this->assertSame(6, (int) $item->quantity);
        // Guncel fiyat kullanilir, eski siparis fiyati degil.
        $this->assertEqualsWithDelta(200, (float) $item->unit_price, 0.001);
    }

    public function test_dealer_cannot_repeat_someone_elses_order(): void
    {
        $owner = Customer::factory()->create();
        $other = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $owner->id]);

        $this->actingAs($other, 'customer')
            ->post(route('account.orders.reorder', $order->number))
            ->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(string $method): array
    {
        return [
            'billing' => [
                'first_name' => 'Ayşe',
                'last_name' => 'Yılmaz',
                'email' => 'ayse@example.com',
                'phone' => '05551234567',
                'city' => 'İstanbul',
                'district' => 'Kadıköy',
                'address_line_1' => 'Moda Cad. 10',
                'country' => 'TR',
            ],
            'payment_method' => $method,
            'accept_terms' => '1',
        ];
    }
}
