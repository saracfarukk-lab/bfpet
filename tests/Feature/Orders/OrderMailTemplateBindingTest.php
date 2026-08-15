<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\PaymentReminderMail;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifications\OrderMailService;
use App\Services\Orders\OrderStatusChanger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderMailTemplateBindingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        EmailTemplate::ensureDefaults();
        config([
            'kosar.safety.allow_live_writes' => true,
            'kosar.safety.channels.notifications' => true,
        ]);
    }

    public function test_payment_reminder_uses_payment_reminder_template(): void
    {
        Mail::fake();

        $order = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'billing_address' => [
                'email' => 'musteri@example.com',
                'first_name' => 'Ali',
                'last_name' => 'Yılmaz',
            ],
        ]);

        $result = app(OrderMailService::class)->sendPaymentReminder($order);

        $this->assertTrue($result['ok']);
        Mail::assertSent(PaymentReminderMail::class, function (PaymentReminderMail $mail) use ($order): bool {
            return $mail->order->is($order)
                && $mail->template?->key === 'payment_reminder'
                && str_contains($mail->envelope()->subject, $order->number);
        });
    }

    public function test_status_change_sends_order_status_updated_template(): void
    {
        Mail::fake();

        $user = User::factory()->superAdmin()->create();
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'billing_address' => [
                'email' => 'musteri@example.com',
                'first_name' => 'Ali',
                'last_name' => 'Yılmaz',
            ],
        ]);

        app(OrderStatusChanger::class)->change($order, OrderStatus::Completed, $user);

        Mail::assertSent(OrderStatusUpdatedMail::class, function (OrderStatusUpdatedMail $mail) use ($order): bool {
            return $mail->order->id === $order->id
                && $mail->template?->key === 'order_status_updated'
                && $mail->params['status'] === OrderStatus::Completed->label();
        });
    }

    public function test_first_fulfilment_skips_status_updated_mail(): void
    {
        Mail::fake();

        $order = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'billing_address' => [
                'email' => 'musteri@example.com',
                'first_name' => 'Ali',
                'last_name' => 'Yılmaz',
            ],
        ]);

        app(OrderMailService::class)->sendStatusUpdated(
            $order,
            OrderStatus::Pending,
            OrderStatus::Processing,
        );

        Mail::assertNothingSent();
    }
}
