<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Order;

class PaymentStarter
{
    public function __construct(
        private readonly PaytrClient $paytr,
        private readonly NkolayClient $nkolay,
    ) {}

    public function start(Order $order, string $ip): PaymentSession
    {
        if ($order->isPaid()) {
            throw new PaymentException('Bu sipariş zaten ödendi.');
        }

        $method = PaymentMethod::tryFrom((string) $order->payment_method)
            ?? PaymentMethod::Paytr;

        if ($method->isOffline()) {
            throw new PaymentException('Bu siparişin tahsilatı online alınmaz.');
        }

        $payment = $order->payments()
            ->where('status', PaymentStatus::Pending)
            ->latest('id')
            ->first()
            ?? $order->payments()->create([
                'gateway' => $method->gateway(),
                'status' => PaymentStatus::Pending,
                'amount' => $order->grand_total,
                'currency' => $order->currency,
                'installment_count' => $order->installment_count,
            ]);

        return $method->gateway() === 'nkolay'
            ? $this->nkolay->start($order, $payment)
            : $this->paytr->start($order, $payment, $ip);
    }
}
