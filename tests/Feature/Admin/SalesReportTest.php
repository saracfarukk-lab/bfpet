<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_report_shows_channel_breakdown(): void
    {
        $user = User::factory()->superAdmin()->create();

        $store = Order::factory()->create([
            'status' => OrderStatus::Completed,
            'created_via' => 'checkout',
            'grand_total' => 1000,
            'placed_at' => now()->subDays(2),
            'paid_at' => now()->subDays(2),
        ]);
        OrderItem::factory()->forProduct(Product::factory()->create(['name' => 'Rapor Fan']), 2)
            ->create(['order_id' => $store->id, 'total' => 1000]);

        Order::factory()->create([
            'status' => OrderStatus::Processing,
            'created_via' => 'marketplace',
            'grand_total' => 500,
            'placed_at' => now()->subDay(),
            'paid_at' => now()->subDay(),
        ]);

        Order::factory()->create([
            'status' => OrderStatus::Cancelled,
            'created_via' => 'admin',
            'grand_total' => 200,
            'placed_at' => now()->subDays(3),
        ]);

        $this->actingAs($user)
            ->get(route('admin.reports.sales', [
                'from' => now()->subDays(7)->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Satış / kanal raporu', false)
            ->assertSee('Mağaza', false)
            ->assertSee('Pazaryeri', false)
            ->assertSee('Rapor Fan', false);

        $this->actingAs($user)
            ->get(route('admin.reports.sales', ['via' => 'marketplace']))
            ->assertOk()
            ->assertSee('Pazaryeri', false)
            ->assertDontSee('Rapor Fan', false);
    }

    public function test_sales_report_requires_orders_view(): void
    {
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_PAGES,
        ])->create();

        $this->actingAs($editor)
            ->get(route('admin.reports.sales'))
            ->assertForbidden();
    }
}
