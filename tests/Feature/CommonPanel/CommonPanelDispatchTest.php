<?php

declare(strict_types=1);

namespace Tests\Feature\CommonPanel;

use App\Enums\DispatchStatus;
use App\Enums\OrderStatus;
use App\Models\CommonPanelDispatch;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CommonPanel\CommonPanelDispatcher;
use App\Services\CommonPanel\CommonPanelPayload;
use App\Services\Orders\OrderStatusChanger;
use App\Support\Auth\Permissions;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CommonPanelDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_processing_an_order_dry_runs_a_common_panel_dispatch(): void
    {
        Http::fake();
        $order = $this->orderWithItem(OrderStatus::Pending);

        app(OrderStatusChanger::class)->change($order, OrderStatus::Processing);

        $dispatch = CommonPanelDispatch::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($dispatch);
        $this->assertSame(DispatchStatus::Sent, $dispatch->status);
        $this->assertTrue($dispatch->was_dry_run);
        $this->assertSame('dry-run-'.$dispatch->id, $dispatch->remote_id);
        $this->assertTrue(
            IntegrationLog::query()->where('channel', 'common_panel')->where('subject_id', $order->id)->where('was_dry_run', true)->exists(),
        );
        Http::assertNothingSent();
    }

    public function test_pending_and_failed_orders_are_not_sent(): void
    {
        Http::fake();
        $pending = $this->orderWithItem(OrderStatus::Pending);
        $failed = $this->orderWithItem(OrderStatus::Pending);

        app(CommonPanelDispatcher::class)->queue($pending);
        app(OrderStatusChanger::class)->change($failed, OrderStatus::Failed);

        $this->assertNull(CommonPanelDispatch::query()->where('order_id', $pending->id)->first());
        $this->assertNull(CommonPanelDispatch::query()->where('order_id', $failed->id)->first());
    }

    public function test_unpaid_on_hold_card_orders_are_not_sent_but_eft_is(): void
    {
        Http::fake();
        $card = $this->orderWithItem(OrderStatus::Pending, 'paytr', 'Kredi Kartı');
        $eft = $this->orderWithItem(OrderStatus::Pending, 'paytr_eft', 'Havale / EFT (PayTR)');

        app(OrderStatusChanger::class)->change($card, OrderStatus::OnHold);
        app(OrderStatusChanger::class)->change($eft, OrderStatus::OnHold);

        $this->assertNull($card->fresh()->commonPanelDispatch);
        $this->assertSame(DispatchStatus::Sent, $eft->fresh()->commonPanelDispatch?->status);
    }

    public function test_already_sent_orders_are_not_sent_twice_unless_forced(): void
    {
        Http::fake();
        $order = $this->orderWithItem(OrderStatus::Pending);
        $dispatcher = app(CommonPanelDispatcher::class);

        app(OrderStatusChanger::class)->change($order, OrderStatus::Processing);
        $first = $order->fresh()->commonPanelDispatch;
        $this->assertNotNull($first);

        $dispatcher->queue($order->fresh(['items', 'commonPanelDispatch']));
        $this->assertSame(1, (int) $first->fresh()->attempts);

        $dispatcher->queue($order->fresh(['items']), force: true);
        $this->assertSame(2, (int) $first->fresh()->attempts);
        $this->assertSame(DispatchStatus::Sent, $first->fresh()->status);
    }

    public function test_payload_marks_online_payments_as_collected_and_adds_the_prepaid_note(): void
    {
        $order = $this->orderWithItem(OrderStatus::Processing, 'paytr', 'Kredi Kartı');
        $order->update(['paid_at' => now(), 'customer_note' => 'Kapıya bırakın']);

        $payload = app(CommonPanelPayload::class)->for($order->fresh(['items']));

        $this->assertSame(1, $payload['payment_collected']);
        $this->assertSame(0, $payload['collect_on_delivery']);
        $this->assertStringContainsString('kapıda tahsilat yok', $payload['order_note']);
        $this->assertSame('laravel', $payload['siparis_kaynagi']);
        $this->assertArrayNotHasKey('api_key', $payload);
        $this->assertSame($order->id, $payload['client_order_id']);
    }

    public function test_cod_orders_are_not_marked_collected(): void
    {
        $order = Order::factory()->paid()->create([
            'payment_method' => 'cod',
            'payment_method_title' => 'Kapıda ödeme',
        ]);
        OrderItem::factory()->forProduct(Product::factory()->create(), 1)->create(['order_id' => $order->id]);

        $payload = app(CommonPanelPayload::class)->for($order->fresh(['items']));

        $this->assertArrayNotHasKey('payment_collected', $payload);
    }

    public function test_live_failure_schedules_retry_without_calling_the_real_host_outside_http_fake(): void
    {
        config([
            'kosar.safety.allow_live_writes' => true,
            'kosar.safety.channels.common_panel' => true,
            'kosar.common_panel.api_key' => 'test-key',
        ]);

        Http::fake([
            '*' => Http::response(['status' => 'error', 'message' => 'kapalı'], 500),
        ]);

        $this->assertTrue(app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_COMMON_PANEL));

        $order = $this->orderWithItem(OrderStatus::Processing);
        $dispatch = app(CommonPanelDispatcher::class)->queue($order);

        $this->assertNotNull($dispatch);
        $this->assertSame(DispatchStatus::Pending, $dispatch->status);
        $this->assertNotNull($dispatch->next_attempt_at);
        $this->assertStringContainsString('HTTP 500', (string) $dispatch->last_error);
        Http::assertSentCount(1);
    }

    public function test_due_command_sends_pending_dispatches(): void
    {
        Http::fake();
        $order = $this->orderWithItem(OrderStatus::Processing);
        CommonPanelDispatch::query()->create([
            'order_id' => $order->id,
            'status' => DispatchStatus::Pending,
            'next_attempt_at' => now()->subMinute(),
        ]);

        $this->artisan('kosar:dispatch-common-panel')->assertSuccessful();

        $this->assertSame(DispatchStatus::Sent, $order->fresh()->commonPanelDispatch?->status);
        Http::assertNothingSent();
    }

    public function test_admin_can_list_and_resend_dispatches(): void
    {
        Http::fake();
        $user = User::factory()->superAdmin()->create();
        $order = $this->orderWithItem(OrderStatus::Processing);
        app(CommonPanelDispatcher::class)->queue($order);
        $dispatch = $order->fresh()->commonPanelDispatch;
        $this->assertNotNull($dispatch);

        $this->actingAs($user)
            ->get(route('admin.common-panel.index'))
            ->assertOk()
            ->assertSee($order->number, false);

        $this->actingAs($user)
            ->post(route('admin.common-panel.retry', $dispatch))
            ->assertRedirect();

        $this->assertSame(2, (int) $dispatch->fresh()->attempts);

        $editor = User::factory()->withPermissions([Permissions::DASHBOARD_VIEW, Permissions::CONTENT_PAGES])->create();
        $this->actingAs($editor)->get(route('admin.common-panel.index'))->assertForbidden();
    }

    private function orderWithItem(
        OrderStatus $status,
        string $method = 'paytr',
        string $title = 'Kredi Kartı',
    ): Order {
        $order = Order::factory()->create([
            'status' => $status,
            'payment_method' => $method,
            'payment_method_title' => $title,
        ]);

        OrderItem::factory()->forProduct(Product::factory()->create(['name' => 'KSV-500']), 2)
            ->create(['order_id' => $order->id, 'name' => 'KSV-500']);

        return $order->fresh(['items']) ?? $order;
    }
}
