<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Mail\AdminOrderMail;
use App\Mail\CustomerOrderMail;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderNotifier
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
        private readonly TelegramNotifier $telegram,
    ) {}

    public function notifyIfDue(Order $order, bool $force = false): void
    {
        $order->refresh();
        $order->loadMissing(['items', 'customer']);

        if (! $order->status->triggersFulfilmentNotifications()) {
            return;
        }

        $this->sendMail($order, $force);
        $this->telegram->send($order, $force);
    }

    private function sendMail(Order $order, bool $force): void
    {
        if (! $force && $this->mailAlreadySent($order)) {
            return;
        }

        $customerEmail = (string) ($order->billing_address['email'] ?? $order->customer?->contactEmail() ?? '');
        $adminEmail = (string) config('kosar.notifications.mail.admin');

        $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'mail.order',
            function () use ($order, $customerEmail, $adminEmail): bool {
                if ($customerEmail !== '') {
                    Mail::to($customerEmail)->send(new CustomerOrderMail($order));
                }

                if ($adminEmail !== '' && $adminEmail !== $customerEmail) {
                    Mail::to($adminEmail)->send(new AdminOrderMail($order));
                }

                $this->logMail($order, wasDryRun: false, extra: [
                    'customer' => $customerEmail,
                    'admin' => $adminEmail,
                ]);

                return true;
            },
            function () use ($order, $customerEmail, $adminEmail): bool {
                $this->logMail($order, wasDryRun: true, extra: [
                    'customer' => $customerEmail,
                    'admin' => $adminEmail,
                ]);

                return true;
            },
            ['order' => $order->number],
        );
    }

    private function mailAlreadySent(Order $order): bool
    {
        return IntegrationLog::query()
            ->where('channel', 'mail')
            ->where('action', 'order.notify')
            ->where('subject_type', $order->getMorphClass())
            ->where('subject_id', $order->id)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function logMail(Order $order, bool $wasDryRun, array $extra = []): void
    {
        IntegrationLog::query()->create([
            'channel' => 'mail',
            'level' => 'info',
            'action' => 'order.notify',
            'message' => $wasDryRun
                ? "E-posta dry-run: sipariş {$order->number}"
                : "E-posta gönderildi: sipariş {$order->number}",
            'context' => $extra,
            'subject_type' => $order->getMorphClass(),
            'subject_id' => $order->id,
            'was_dry_run' => $wasDryRun,
        ]);
    }

    public function resendTelegram(Order $order): void
    {
        try {
            $this->telegram->send($order, force: true);
        } catch (Throwable) {
            // Panel tekrar gonderiminde hata siparis ekranini kirilmasin.
        }
    }
}
