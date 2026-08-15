<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Enums\StockStatus;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_can_be_added_to_the_cart_and_quantities_update(): void
    {
        $product = Product::factory()->priced(2500)->create([
            'name' => 'KSV-500',
            'stock_quantity' => 10,
        ]);

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect('/sepet/');

        $this->get('/sepet/')
            ->assertOk()
            ->assertSee('KSV-500', false)
            ->assertSee('noindex, nofollow', false);

        $itemId = CartItem::query()->firstOrFail()->id;

        $this->post(route('cart.update'), [
            'item_id' => $itemId,
            'quantity' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    }

    public function test_buy_now_adds_the_product_and_opens_checkout(): void
    {
        $product = Product::factory()->priced(2500)->create(['stock_quantity' => 5]);

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'intent' => 'buy',
        ])->assertRedirect('/odeme/');

        $this->get('/odeme/')->assertOk()->assertSee($product->name, false);
    }

    public function test_the_cart_suggests_related_products_from_the_same_category(): void
    {
        $category = ProductCategory::factory()->create();
        $product = Product::factory()->priced(2500)->create([
            'name' => 'KSV-500',
            'stock_quantity' => 5,
        ]);
        $related = Product::factory()->priced(2800)->create([
            'name' => 'KSV-600',
            'stock_quantity' => 5,
        ]);
        $product->categories()->attach($category);
        $related->categories()->attach($category);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->get('/sepet/')
            ->assertOk()
            ->assertSee('KSV-500', false)
            ->assertSee('Bunları da beğenebilirsiniz', false)
            ->assertSee('KSV-600', false);
    }

    public function test_out_of_stock_products_cannot_be_added(): void
    {
        $product = Product::factory()->create([
            'stock_quantity' => 0,
            'stock_status' => StockStatus::OutOfStock,
            'allow_backorders' => false,
        ]);

        $this->from($product->url())
            ->post(route('cart.add'), ['product_id' => $product->id])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');
    }

    public function test_variable_products_require_a_variation_and_use_its_price(): void
    {
        $product = Product::factory()->variable()->create(['name' => 'KSV-VAR']);
        $variation = ProductVariation::factory()->create([
            'product_id' => $product->id,
            'sku' => 'KSV-VAR-B',
            'attribute_values' => ['pa_renk' => 'Beyaz'],
            'regular_price' => 5299,
            'manage_stock' => true,
            'stock_quantity' => 4,
            'stock_status' => StockStatus::InStock,
        ]);

        $this->from($product->url())
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'variation_id' => $variation->id,
            'quantity' => 1,
        ])->assertRedirect('/sepet/');

        $this->get('/sepet/')
            ->assertOk()
            ->assertSee('KSV-VAR', false)
            ->assertSee('5.299', false);

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variation_id' => $variation->id,
            'quantity' => 1,
        ]);
    }

    public function test_a_coupon_reduces_the_cart_total(): void
    {
        $product = Product::factory()->priced(2000)->create(['stock_quantity' => 5]);
        Coupon::query()->create([
            'code' => 'INDIRIM10',
            'type' => 'percent',
            'amount' => 10,
            'is_active' => true,
        ]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('cart.coupon'), ['code' => 'indirim10'])->assertRedirect();

        $this->get('/sepet/')->assertSee('İndirim', false);
    }

    public function test_guest_checkout_creates_a_pending_order_and_reserves_stock(): void
    {
        $product = Product::factory()->priced(2500)->create([
            'name' => 'Duvar tipi vantilatör',
            'stock_quantity' => 8,
        ]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);

        $this->post(route('checkout.store'), $this->checkoutPayload())
            ->assertRedirect();

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('paytr', $order->payment_method);
        $this->assertSame(2, $order->items()->sum('quantity'));
        $this->assertSame(5000.0, (float) $order->grand_total);
        $this->assertTrue($order->is_free_shipping);
        $this->assertTrue($order->is_corporate);
        $this->assertSame('Koşar Sanayi A.Ş.', $order->company_title);

        $this->assertDatabaseHas('stock_reservations', [
            'product_id' => $product->id,
            'quantity' => 2,
            'order_id' => $order->id,
        ]);

        $this->assertSame(8, (int) $product->fresh()->stock_quantity);

        $this->get(route('checkout.pay', $order))
            ->assertOk()
            ->assertSee('dry-run', false)
            ->assertSee('noindex, nofollow', false);

        $this->assertDatabaseMissing('integration_logs', [
            'channel' => 'telegram',
            'subject_id' => $order->id,
        ]);
        $this->assertDatabaseMissing('common_panel_dispatches', [
            'order_id' => $order->id,
        ]);
    }

    public function test_checkout_is_blocked_when_stock_is_insufficient(): void
    {
        $product = Product::factory()->priced(2500)->create(['stock_quantity' => 1]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $product->update(['stock_quantity' => 0, 'stock_status' => StockStatus::OutOfStock]);

        $this->from('/odeme/')
            ->post(route('checkout.store'), $this->checkoutPayload())
            ->assertRedirect('/sepet/')
            ->assertSessionHasErrors('cart');
    }

    public function test_empty_checkout_redirects_to_the_cart(): void
    {
        $this->get('/odeme/')->assertRedirect('/sepet/');
    }

    public function test_checkout_can_use_a_separate_shipping_address(): void
    {
        $product = Product::factory()->priced(2500)->create(['stock_quantity' => 4]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->get('/odeme/')
            ->assertOk()
            ->assertSee('Teslimat adresi', false)
            ->assertSee('Farklı teslimat adresine gönder', false);

        $payload = $this->checkoutPayload();
        $payload['ship_to_different'] = '1';
        $payload['shipping'] = [
            'first_name' => 'Mehmet',
            'last_name' => 'Demir',
            'phone' => '05559876543',
            'city' => 'Ankara',
            'district' => 'Çankaya',
            'address_line_1' => 'Tunalı Hilmi 12',
            'country' => 'TR',
        ];

        $this->post(route('checkout.store'), $payload)->assertRedirect();

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame('İstanbul', $order->billing_address['city']);
        $this->assertSame('Ankara', $order->shipping_address['city']);
        $this->assertSame('Mehmet', $order->shipping_address['first_name']);
        $this->assertSame('ayse@example.com', $order->shipping_address['email']);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutPayload(): array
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
            'is_corporate' => '1',
            'company_title' => 'Koşar Sanayi A.Ş.',
            'tax_office' => 'Kadıköy',
            'tax_number' => '1234567890',
            'invoice_address' => 'Moda Cad. 10 Kadıköy',
            'payment_method' => 'paytr',
            'accept_terms' => '1',
        ];
    }
}
