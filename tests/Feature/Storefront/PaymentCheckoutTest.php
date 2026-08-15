<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\Product;
use App\Services\Payments\PaytrHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        Mail::fake();
    }

    public function test_paytr_callback_with_valid_hmac_marks_the_order_paid_and_consumes_stock(): void
    {
        [$product, $order] = $this->placePendingOrder(2500, 2);

        $this->get(route('checkout.pay', $order))->assertOk();

        $payment = $order->payments()->firstOrFail();
        $oid = (string) $payment->provider_reference;
        $amount = (string) (int) round((float) $order->grand_total * 100);
        $payload = $this->paytrPayload($oid, 'success', $amount);

        $this->post(route('payment.paytr.callback'), $payload)
            ->assertOk()
            ->assertSee('OK');

        $order->refresh();
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertTrue($payment->fresh()->was_dry_run);
        $this->assertSame(6, (int) $product->fresh()->stock_quantity);

        $this->assertTrue(
            IntegrationLog::query()->where('channel', 'telegram')->where('subject_id', $order->id)->where('was_dry_run', true)->exists(),
        );
        $this->assertTrue(
            IntegrationLog::query()->where('channel', 'mail')->where('subject_id', $order->id)->where('was_dry_run', true)->exists(),
        );
        $this->assertDatabaseHas('common_panel_dispatches', [
            'order_id' => $order->id,
            'status' => 'sent',
        ]);
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_invalid_paytr_hash_is_rejected_and_leaves_the_order_pending(): void
    {
        [, $order] = $this->placePendingOrder();
        $this->get(route('checkout.pay', $order))->assertOk();

        $oid = (string) $order->payments()->firstOrFail()->provider_reference;
        $amount = (string) (int) round((float) $order->grand_total * 100);

        $this->post(route('payment.paytr.callback'), [
            'merchant_oid' => $oid,
            'status' => 'success',
            'total_amount' => $amount,
            'hash' => 'invalid',
        ])->assertStatus(400);

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_duplicate_paytr_callback_is_idempotent(): void
    {
        [$product, $order] = $this->placePendingOrder(2500, 1);
        $this->get(route('checkout.pay', $order))->assertOk();

        $oid = (string) $order->payments()->firstOrFail()->provider_reference;
        $amount = (string) (int) round((float) $order->grand_total * 100);
        $payload = $this->paytrPayload($oid, 'success', $amount);

        $this->post(route('payment.paytr.callback'), $payload)->assertOk()->assertSee('OK');
        $this->post(route('payment.paytr.callback'), $payload)->assertOk()->assertSee('OK');

        $this->assertSame(1, $order->payments()->where('status', PaymentStatus::Paid)->count());
        $this->assertSame(7, (int) $product->fresh()->stock_quantity);
        $this->assertSame(1, IntegrationLog::query()->where('channel', 'telegram')->where('subject_id', $order->id)->count());
    }

    public function test_failed_callback_marks_the_order_failed_without_telegram(): void
    {
        [$product, $order] = $this->placePendingOrder();
        $this->get(route('checkout.pay', $order))->assertOk();

        $oid = (string) $order->payments()->firstOrFail()->provider_reference;
        $amount = (string) (int) round((float) $order->grand_total * 100);

        $this->post(route('payment.paytr.callback'), $this->paytrPayload($oid, 'failed', $amount))
            ->assertOk()
            ->assertSee('OK');

        $this->assertSame(OrderStatus::Failed, $order->fresh()->status);
        $this->assertSame(8, (int) $product->fresh()->stock_quantity);
        $this->assertFalse(
            IntegrationLog::query()->where('channel', 'telegram')->where('subject_id', $order->id)->exists(),
        );
    }

    public function test_eft_success_puts_the_order_on_hold_and_notifies(): void
    {
        [, $order] = $this->placePendingOrder(paymentMethod: 'paytr_eft');
        $this->get(route('checkout.pay', $order))->assertOk();

        $oid = (string) $order->payments()->firstOrFail()->provider_reference;
        $amount = (string) (int) round((float) $order->grand_total * 100);

        $this->post(route('payment.paytr.callback'), $this->paytrPayload($oid, 'success', $amount))
            ->assertOk()
            ->assertSee('OK');

        $this->assertSame(OrderStatus::OnHold, $order->fresh()->status);
        $this->assertTrue(
            IntegrationLog::query()->where('channel', 'telegram')->where('subject_id', $order->id)->exists(),
        );
    }

    public function test_dry_run_simulate_success_redirects_to_thanks(): void
    {
        [, $order] = $this->placePendingOrder();

        $this->get(route('checkout.pay', $order))->assertOk();

        $this->post(route('checkout.simulate', $order), ['result' => 'success'])
            ->assertRedirect(route('checkout.thanks'));

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->get(route('checkout.thanks'))
            ->assertOk()
            ->assertSee($order->number, false);
        Http::assertNothingSent();
    }

    /**
     * @return array{0: Product, 1: Order}
     */
    private function placePendingOrder(float $price = 2500, int $quantity = 2, string $paymentMethod = 'paytr'): array
    {
        $product = Product::factory()->priced($price)->create([
            'name' => 'Duvar tipi vantilatör',
            'stock_quantity' => 8,
        ]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => $quantity]);

        $this->post(route('checkout.store'), [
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
            'payment_method' => $paymentMethod,
            'accept_terms' => '1',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        return [$product, $order];
    }

    /**
     * @return array<string, string>
     */
    private function paytrPayload(string $oid, string $status, string $amount): array
    {
        return [
            'merchant_oid' => $oid,
            'status' => $status,
            'total_amount' => $amount,
            'hash' => PaytrHasher::callback(
                $oid,
                (string) config('kosar.payments.paytr.merchant_salt'),
                $status,
                $amount,
                (string) config('kosar.payments.paytr.merchant_key'),
            ),
        ];
    }
}
