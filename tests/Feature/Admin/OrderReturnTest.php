<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_return_restocks_and_marks_order_refunded(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['stock_quantity' => 5, 'manage_stock' => true]);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        $item = OrderItem::factory()->forProduct($product, 2)->create(['order_id' => $order->id]);

        $this->actingAs($user)
            ->put(route('admin.orders.status', $order), ['status' => OrderStatus::Processing->value])
            ->assertRedirect();
        $this->assertSame(3, (int) $product->fresh()->stock_quantity);

        $this->actingAs($user)
            ->put(route('admin.orders.status', $order->fresh()), ['status' => OrderStatus::Completed->value])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('admin.returns.store'), [
                'order_id' => $order->id,
                'reason' => 'defective',
                'restock' => '1',
                'lines' => [
                    ['order_item_id' => $item->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect();

        $return = OrderReturn::query()->firstOrFail();
        $this->assertSame(ReturnStatus::Requested, $return->status);

        $this->actingAs($user)->post(route('admin.returns.approve', $return))->assertRedirect();
        $this->actingAs($user)->post(route('admin.returns.complete', $return->fresh()))->assertRedirect();

        $this->assertSame(ReturnStatus::Refunded, $return->fresh()->status);
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(5, (int) $product->fresh()->stock_quantity);
    }

    public function test_partial_return_keeps_order_status(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['stock_quantity' => 10, 'manage_stock' => true]);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        $item = OrderItem::factory()->forProduct($product, 4)->create(['order_id' => $order->id]);

        $this->actingAs($user)
            ->put(route('admin.orders.status', $order), ['status' => OrderStatus::Processing->value])
            ->assertRedirect();
        $this->assertSame(6, (int) $product->fresh()->stock_quantity);

        $this->actingAs($user)
            ->post(route('admin.returns.store'), [
                'order_id' => $order->id,
                'restock' => '1',
                'lines' => [
                    ['order_item_id' => $item->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect();

        $return = OrderReturn::query()->firstOrFail();
        $this->actingAs($user)->post(route('admin.returns.approve', $return));
        $this->actingAs($user)->post(route('admin.returns.complete', $return->fresh()));

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->assertSame(7, (int) $product->fresh()->stock_quantity);
        $this->assertSame(ReturnStatus::Refunded, $return->fresh()->status);
    }

    public function test_returns_index_requires_orders_view(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.returns.index'))
            ->assertOk()
            ->assertSee('İadeler', false);
    }
}
