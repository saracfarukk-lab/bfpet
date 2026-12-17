<?php

declare(strict_types=1);

namespace Tests\Feature\Dealer;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WholesalePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['kosar.dealer.enabled' => true]);
    }

    public function test_guest_sees_wholesale_list_without_prices(): void
    {
        Product::factory()->create(['name' => 'Lupox Mama 15 Kg', 'sku' => 'LPX-15', 'regular_price' => 1234.56]);

        $this->get(route('wholesale'))
            ->assertOk()
            ->assertSee('Toptan Alım')
            ->assertSee('LPX-15')
            ->assertSee('Bayilere özel')
            ->assertSee('bayi başvurusu', false)
            ->assertDontSee('1.234,56')
            ->assertDontSee('name="rows[0][quantity]"', false);
    }

    public function test_pending_dealer_cannot_see_prices_or_quick_order(): void
    {
        Product::factory()->create(['sku' => 'LPX-15', 'regular_price' => 1234.56]);
        $pending = Customer::factory()->pendingDealer()->create();

        $this->actingAs($pending, 'customer')
            ->get(route('wholesale'))
            ->assertOk()
            ->assertDontSee('1.234,56');

        $this->actingAs($pending, 'customer')
            ->get(route('account.quick-order'))
            ->assertRedirect();
    }

    public function test_approved_dealer_sees_dealer_price_and_adds_selected_rows_to_cart(): void
    {
        $group = CustomerGroup::query()->create([
            'name' => 'Bayi', 'slug' => 'bayi', 'is_active' => true, 'discount_rate' => 10,
        ]);
        $dealer = Customer::factory()->create();
        $dealer->groups()->attach($group->id);

        $a = Product::factory()->create(['sku' => 'LPX-15', 'regular_price' => 1000]);
        Product::factory()->create(['sku' => 'MNX-02', 'regular_price' => 500]);

        $this->actingAs($dealer, 'customer')
            ->get(route('wholesale'))
            ->assertOk()
            ->assertSee('900,00')
            ->assertSee('name="rows[0][quantity]"', false)
            ->assertDontSee('Bayilere özel');

        $this->actingAs($dealer, 'customer')
            ->post(route('account.quick-order.store'), [
                'skip_empty' => '1',
                'rows' => [
                    ['code' => 'LPX-15', 'quantity' => 3],
                    ['code' => 'MNX-02', 'quantity' => 0],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cart_items', ['product_id' => $a->id, 'quantity' => 3]);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_header_links_to_wholesale_page(): void
    {
        $this->get(route('wholesale'))->assertSee('data-wholesale-link', false);
    }
}
