<?php

declare(strict_types=1);

namespace Tests\Feature\Pricing;

use App\Enums\StockStatus;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupPrice;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Services\Cart\CartManager;
use App\Services\Pricing\DealerPricing;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DealerPricingTest extends TestCase
{
    use RefreshDatabase;

    private function dealerGroup(float $rate = 0, string $name = 'Bayi A'): CustomerGroup
    {
        return CustomerGroup::query()->create([
            'name' => $name,
            'slug' => CustomerGroup::makeSlug($name),
            'badge_color' => 'blue',
            'discount_rate' => $rate,
            'is_active' => true,
        ]);
    }

    private function dealer(CustomerGroup ...$groups): Customer
    {
        $customer = Customer::factory()->create();
        $customer->groups()->attach(collect($groups)->pluck('id'));

        return $customer;
    }

    private function pricing(): DealerPricing
    {
        return app(DealerPricing::class);
    }

    public function test_guests_and_customers_without_group_pay_the_normal_price(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $this->dealerGroup(20);

        $this->assertSame(1000.0, $this->pricing()->unitPrice($product));
        $this->assertSame(1000.0, $this->pricing()->unitPrice($product, null, Customer::factory()->create()));
    }

    public function test_group_discount_is_applied_to_the_list_price(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $dealer = $this->dealer($this->dealerGroup(15));

        $this->assertSame(850.0, $this->pricing()->unitPrice($product, null, $dealer));
    }

    public function test_special_price_wins_over_group_discount(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $group = $this->dealerGroup(15);
        CustomerGroupPrice::query()->create(['customer_group_id' => $group->id, 'product_id' => $product->id, 'price' => 900]);

        // Özel fiyat iskontodan yüksek olsa bile o ürün için iskonto uygulanmaz.
        $this->assertSame(900.0, $this->pricing()->unitPrice($product, null, $this->dealer($group)));
    }

    public function test_cheaper_campaign_price_wins(): void
    {
        $product = Product::factory()->priced(1000)->onSale(700)->create();
        $dealer = $this->dealer($this->dealerGroup(10));

        $this->assertSame(700.0, $this->pricing()->unitPrice($product, null, $dealer));
    }

    public function test_lowest_price_across_multiple_groups_wins(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $a = $this->dealerGroup(10, 'Bayi A');
        $b = $this->dealerGroup(25, 'Bayi B');

        $this->assertSame(750.0, $this->pricing()->unitPrice($product, null, $this->dealer($a, $b)));
    }

    public function test_inactive_groups_are_ignored(): void
    {
        $product = Product::factory()->priced(1000)->create();
        $group = $this->dealerGroup(30);
        $group->update(['is_active' => false]);

        $this->assertSame(1000.0, $this->pricing()->unitPrice($product, null, $this->dealer($group)));
    }

    public function test_variation_specific_price_beats_product_wide_price(): void
    {
        $product = Product::factory()->variable()->create();
        $red = ProductVariation::factory()->create(['product_id' => $product->id, 'regular_price' => 500, 'is_active' => true]);
        $blue = ProductVariation::factory()->create(['product_id' => $product->id, 'regular_price' => 500, 'is_active' => true]);
        $group = $this->dealerGroup();
        CustomerGroupPrice::query()->create(['customer_group_id' => $group->id, 'product_id' => $product->id, 'price' => 450]);
        CustomerGroupPrice::query()->create(['customer_group_id' => $group->id, 'product_id' => $product->id, 'product_variation_id' => $red->id, 'price' => 400]);
        $dealer = $this->dealer($group);

        $this->assertSame(400.0, $this->pricing()->unitPrice($product, $red, $dealer));
        $this->assertSame(450.0, $this->pricing()->unitPrice($product, $blue, $dealer));
        $this->assertSame(400.0, $this->pricing()->catalogPrice($product, $dealer));
        $this->assertSame(500.0, $this->pricing()->catalogCompareAtPrice($product, $dealer));
    }

    public function test_cart_uses_dealer_price_and_product_page_shows_it(): void
    {
        $product = Product::factory()->priced(1000)->create(['stock_quantity' => 10]);
        $dealer = $this->dealer($this->dealerGroup(20));

        $this->actingAs($dealer, 'customer')
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect();

        $this->assertSame('800.00', CartItem::query()->firstOrFail()->unit_price);

        $this->actingAs($dealer, 'customer')
            ->get($product->url())
            ->assertOk()
            ->assertSee('800,00', false)
            ->assertSee('Bayi fiyatı', false);
    }

    public function test_guest_cart_is_repriced_when_the_dealer_logs_in(): void
    {
        $product = Product::factory()->priced(1000)->create(['stock_quantity' => 10, 'stock_status' => StockStatus::InStock]);
        $dealer = $this->dealer($this->dealerGroup(20));

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->assertSame('1000.00', CartItem::query()->firstOrFail()->unit_price);

        $cart = CartItem::query()->firstOrFail()->cart;
        app(CartManager::class)->reprice($cart, $dealer);

        $this->assertSame('800.00', CartItem::query()->firstOrFail()->unit_price);
    }

    public function test_admin_can_set_discount_and_special_prices(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $product = Product::factory()->priced(1000)->create(['name' => 'Kedi Maması 10kg']);

        $this->actingAs($admin)
            ->post(route('admin.customer-groups.store'), [
                'name' => 'Bayi Gold',
                'badge_color' => 'amber',
                'discount_rate' => 12.5,
            ])->assertRedirect();

        $group = CustomerGroup::query()->where('name', 'Bayi Gold')->firstOrFail();
        $this->assertSame('12.50', $group->discount_rate);

        $this->actingAs($admin)
            ->get(route('admin.customer-groups.prices.index', ['customerGroup' => $group, 'q' => 'Kedi']))
            ->assertOk()
            ->assertSee('Kedi Maması 10kg', false);

        $this->actingAs($admin)
            ->post(route('admin.customer-groups.prices.store', $group), ['product_id' => $product->id, 'price' => 777])
            ->assertRedirect();
        $this->actingAs($admin)
            ->post(route('admin.customer-groups.prices.store', $group), ['product_id' => $product->id, 'price' => 750])
            ->assertRedirect();

        $this->assertSame(1, CustomerGroupPrice::query()->count());
        $row = CustomerGroupPrice::query()->firstOrFail();
        $this->assertSame('750.00', $row->price);

        $this->actingAs($admin)
            ->delete(route('admin.customer-groups.prices.destroy', [$group, $row]))
            ->assertRedirect();
        $this->assertSame(0, CustomerGroupPrice::query()->count());
    }

    public function test_special_prices_require_manage_permission_and_matching_variation(): void
    {
        $viewer = User::factory()->withPermissions([Permissions::DASHBOARD_VIEW, Permissions::CUSTOMERS_VIEW])->create();
        $admin = User::factory()->superAdmin()->create();
        $group = $this->dealerGroup();
        $product = Product::factory()->priced(1000)->create();
        $other = ProductVariation::factory()->create(['product_id' => Product::factory()->variable()->create()->id]);

        $this->actingAs($viewer)
            ->get(route('admin.customer-groups.prices.index', $group))
            ->assertOk();
        $this->actingAs($viewer)
            ->post(route('admin.customer-groups.prices.store', $group), ['product_id' => $product->id, 'price' => 1])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.customer-groups.prices.store', $group), [
                'product_id' => $product->id,
                'product_variation_id' => $other->id,
                'price' => 1,
            ])
            ->assertSessionHasErrors('product_variation_id');
    }
}
