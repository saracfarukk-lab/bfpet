<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\PaymentReminderMail;
use App\Models\Order;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Mail;

/**
 * Sipariş müşteri e-postaları — panel EmailTemplate kayıtlarına bağlı.
 */
class OrderMailService
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
    ) {}

    /**
     * Panel durum değişiminde order_status_updated şablonunu kullanır.
     * İlk fulfilment (pending→processing vb.) OrderNotifier confirmation'a bırakılır.
     */
    public function sendStatusUpdated(Order $order, OrderStatus $from, OrderStatus $to): bool
    {
        if (! $this->shouldSendStatusUpdated($from, $to)) {
            return false;
        }

        $email = $this->customerEmail($order);
        if ($email === '') {
            return false;
        }

        $order->loadMissing('items');

        return (bool) $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'mail.order_status_updated',
            function () use ($email, $order): bool {
                Mail::to($email)->send(new OrderStatusUpdatedMail($order));

                return true;
            },
            fn (): bool => true,
            ['order' => $order->number, 'from' => $from->value, 'to' => $to->value],
        );
    }

    /**
     * @return array{ok: bool, error: ?string, dry_run: bool}
     */
    public function sendPaymentReminder(Order $order): array
    {
        if ($order->status !== OrderStatus::Pending) {
            return ['ok' => false, 'error' => 'Yalnızca ödeme bekleyen siparişlere hatırlatma gönderilir.', 'dry_run' => false];
        }

        $email = $this->customerEmail($order);
        if ($email === '') {
            return ['ok' => false, 'error' => 'Siparişte e-posta yok.', 'dry_run' => false];
        }

        $order->loadMissing(['items', 'customer']);
        $dryRun = false;

        $sent = (bool) $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'mail.payment_reminder',
            function () use ($email, $order): bool {
                Mail::to($email)->send(new PaymentReminderMail($order));
                $order->update(['payment_reminder_sent_at' => now()]);

                return true;
            },
            function () use ($order, &$dryRun): bool {
                $dryRun = true;
                $order->update(['payment_reminder_sent_at' => now()]);

                return true;
            },
            ['order' => $order->number],
        );

        if (! $sent) {
            return ['ok' => false, 'error' => 'Hatırlatma gönderilemedi.', 'dry_run' => $dryRun];
        }

        return ['ok' => true, 'error' => null, 'dry_run' => $dryRun];
    }

    private function shouldSendStatusUpdated(OrderStatus $from, OrderStatus $to): bool
    {
        // İlk fulfilment bildiriminde OrderNotifier order_confirmation gönderir.
        if (! $from->triggersFulfilmentNotifications() && $to->triggersFulfilmentNotifications()) {
            return false;
        }

        return true;
    }

    private function customerEmail(Order $order): string
    {
        return (string) ($order->billing_address['email'] ?? $order->customer?->contactEmail() ?? '');
    }
}
