<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_360_shows_ltv_orders_addresses_and_note(): void
    {
        $user = User::factory()->superAdmin()->create();
        $customer = Customer::factory()->create([
            'first_name' => 'Ayşe',
            'last_name' => 'Yılmaz',
            'email' => 'ayse360@example.com',
        ]);

        CustomerAddress::factory()->create([
            'customer_id' => $customer->id,
            'type' => CustomerAddress::TYPE_SHIPPING,
            'city' => 'İstanbul',
            'address_line_1' => 'Test Cad. 1',
            'is_default' => true,
        ]);

        Order::factory()->create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Completed,
            'grand_total' => 1500,
            'placed_at' => now()->subDays(3),
            'paid_at' => now()->subDays(3),
            'number' => 'KG360001',
        ]);

        Order::factory()->create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Cancelled,
            'grand_total' => 999,
            'placed_at' => now()->subDay(),
            'number' => 'KG360002',
        ]);

        $this->actingAs($user)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Müşteri 360', false)
            ->assertSee('Ayşe Yılmaz', false)
            ->assertSee('1.500,00', false)
            ->assertSee('KG360001', false)
            ->assertSee('İstanbul', false)
            ->assertSee('İç not', false)
            ->assertSee('Teslimat', false);
    }

    public function test_customer_admin_note_can_be_saved(): void
    {
        $user = User::factory()->superAdmin()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($user)
            ->put(route('admin.customers.note', $customer), [
                'admin_note' => 'VIP aday — telefonla ara',
            ])
            ->assertRedirect();

        $this->assertSame('VIP aday — telefonla ara', $customer->fresh()->admin_note);

        $viewer = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CUSTOMERS_VIEW,
        ])->create();

        $this->actingAs($viewer)
            ->put(route('admin.customers.note', $customer), [
                'admin_note' => 'hack',
            ])
            ->assertForbidden();
    }
}
