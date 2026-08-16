<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Payment;
use App\Models\PaymentCallback;
use App\Services\Orders\OrderStatusChanger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

class PaymentCallbackProcessor
{
    public function __construct(private readonly OrderStatusChanger $statuses) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function process(
        string $gateway,
        string $reference,
        string $status,
        string $totalAmount,
        string $signature,
        bool $signatureValid,
        array $payload,
        string $ip,
        ?int $expectedAmountKurus = null,
    ): string {
        if (PaymentCallback::alreadyProcessed($gateway, $reference, $signature)) {
            return 'OK';
        }

        try {
            $callback = PaymentCallback::query()->create([
                'gateway' => $gateway,
                'reference' => $reference,
                'signature' => $signature,
                'signature_valid' => $signatureValid,
                'payload' => $payload,
                'ip_address' => $ip,
                'result' => $signatureValid ? 'received' : 'invalid_signature',
            ]);
        } catch (QueryException) {
            return 'OK';
        }

        if (! $signatureValid) {
            return $gateway === 'paytr' ? 'PAYTR notification failed: bad hash' : 'INVALID';
        }

        $payment = Payment::query()
            ->with('order')
            ->where('gateway', $gateway)
            ->where('provider_reference', $reference)
            ->latest('id')
            ->first();

        $order = $payment?->order ?? $this->orderFromReference($gateway, $reference);

        if ($order === null) {
            $callback->update(['result' => 'order_not_found', 'processed_at' => now()]);

            return 'OK';
        }

        $success = in_array(strtolower($status), ['success', 'paid', 'ok'], true);

        DB::transaction(function () use ($order, $payment, $callback, $success, $status, $totalAmount, $payload, $expectedAmountKurus): void {
            $payment ??= $order->payments()->create([
                'gateway' => $callback->gateway,
                'status' => PaymentStatus::Pending,
                'amount' => $order->grand_total,
                'currency' => $order->currency,
                'provider_reference' => $callback->reference,
            ]);

            if ($success) {
                $this->markPaid($order, $payment, $payload, $totalAmount, $expectedAmountKurus);
            } else {
                $this->markFailed($order, $payment, $status, $payload);
            }

            $callback->update([
                'result' => $success ? 'paid' : 'failed',
                'processed_at' => now(),
            ]);
        });

        return 'OK';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Order $order, Payment $payment, array $payload, string $totalAmount, ?int $expectedAmountKurus): void
    {
        $installments = isset($payload['installment_count']) ? (int) $payload['installment_count'] : $order->installment_count;

        $payment->update([
            'status' => PaymentStatus::Paid,
            'installment_count' => $installments ?: null,
            'response_payload' => $payload,
            'completed_at' => now(),
            'failure_reason' => null,
        ]);

        if ($order->paid_at === null) {
            $order->update(['paid_at' => now()]);
        }

        $this->maybeNoteInstallmentFee($order, $totalAmount, $expectedAmountKurus ?? (int) round((float) $order->grand_total * 100));

        $method = PaymentMethod::tryFrom((string) $order->payment_method) ?? PaymentMethod::Paytr;
        $target = $method->paidOrderStatus();

        if ($order->status !== $target && $order->status === OrderStatus::Pending) {
            $this->statuses->change($order, $target, null, 'Ödeme bildirimi alındı.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markFailed(Order $order, Payment $payment, string $status, array $payload): void
    {
        $payment->update([
            'status' => PaymentStatus::Failed,
            'failure_reason' => $status,
            'response_payload' => $payload,
            'completed_at' => now(),
        ]);

        if ($order->status === OrderStatus::Pending) {
            try {
                $this->statuses->change($order, OrderStatus::Failed, null, 'Ödeme başarısız: '.$status);
            } catch (Throwable) {
                // Durum gecisi reddedilirse siparis pending kalir.
            }
        }
    }

    private function maybeNoteInstallmentFee(Order $order, string $totalAmount, int $expectedKurus): void
    {
        $received = (int) $totalAmount;

        if ($received <= $expectedKurus) {
            return;
        }

        $fee = round(($received - $expectedKurus) / 100, 2);

        OrderNote::query()->create([
            'order_id' => $order->id,
            'body' => 'Taksit vade farkı: '.$fee.' TL (sağlayıcı bildirimi).',
            'is_customer_visible' => false,
        ]);
    }

    private function orderFromReference(string $gateway, string $reference): ?Order
    {
        if ($gateway === 'nkolay') {
            if (preg_match('/^Laravel\|(\d+)\|/', $reference, $match) === 1) {
                return Order::query()->find((int) $match[1]);
            }
        }

        $separator = $gateway === 'nkolay'
            ? (string) config('kosar.payments.nkolay.oid_separator')
            : (string) config('kosar.payments.paytr.oid_separator');

        $parts = explode($separator, $reference, 2);

        if (count($parts) !== 2 || ! ctype_digit($parts[1])) {
            return null;
        }

        return Order::query()->find((int) $parts[1]);
    }
}
