<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_returns_products_and_orders(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['name' => 'KSV Arama Fan', 'sku' => 'KSV-ARA-01']);
        $customer = Customer::factory()->create(['email' => 'arama@example.com', 'first_name' => 'Ayşe']);
        $order = Order::factory()->create([
            'number' => 'KG888001',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Processing,
        ]);

        $this->actingAs($user)
            ->getJson(route('admin.search', ['q' => 'KSV']))
            ->assertOk()
            ->assertJsonFragment(['title' => $product->name])
            ->assertJsonFragment(['url' => route('admin.products.edit', $product)]);

        $this->actingAs($user)
            ->getJson(route('admin.search', ['q' => 'KG888']))
            ->assertOk()
            ->assertJsonFragment(['title' => $order->number]);
    }

    public function test_global_search_respects_permissions(): void
    {
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_PAGES,
        ])->create();

        Product::factory()->create(['name' => 'Gizli Ürün XYZ']);

        $this->actingAs($editor)
            ->getJson(route('admin.search', ['q' => 'Gizli']))
            ->assertOk()
            ->assertJsonPath('groups', []);
    }
}
