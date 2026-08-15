<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\IntegrationLog;
use App\Models\Order;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Http;

class TelegramNotifier
{
    public function __construct(private readonly LiveWriteGuard $guard) {}

    public function send(Order $order, bool $force = false): void
    {
        if (! $force && $this->alreadySent($order)) {
            return;
        }

        $text = $this->format($order);

        $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'telegram.sendOrder',
            function () use ($order, $text): bool {
                $token = (string) config('kosar.notifications.telegram.bot_token');
                $chatId = (string) config('kosar.notifications.telegram.chat_id');

                if ($token === '' || $chatId === '') {
                    $this->log($order, $text, wasDryRun: false, extra: ['skipped' => 'missing_credentials']);

                    return false;
                }

                Http::timeout(15)->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'disable_web_page_preview' => true,
                ]);

                $this->log($order, $text, wasDryRun: false);

                return true;
            },
            function () use ($order, $text): bool {
                $this->log($order, $text, wasDryRun: true);

                return true;
            },
            ['order' => $order->number],
        );
    }

    public function alreadySent(Order $order): bool
    {
        return IntegrationLog::query()
            ->where('channel', 'telegram')
            ->where('action', 'order.notify')
            ->where('subject_type', $order->getMorphClass())
            ->where('subject_id', $order->id)
            ->exists();
    }

    public function format(Order $order): string
    {
        $order->loadMissing('items');

        $billing = $order->billing_address ?? [];
        $shipping = $order->shipping_address ?? $billing;
        $lines = [
            'Yeni sipariş',
            'No: '.$order->number,
            'Ad: '.$order->customerName(),
            'Tel: '.($billing['phone'] ?? '—'),
            'Ürünler:',
        ];

        foreach ($order->items as $item) {
            $lines[] = '- '.$item->name.' × '.$item->quantity;
        }

        $lines[] = 'Ödeme: '.($order->payment_method_title ?? $order->payment_method);
        $lines[] = 'Fiyat: '.$order->grand_total.' '.$order->currency;
        $lines[] = 'İl/İlçe: '.trim(($shipping['city'] ?? '').' / '.($shipping['district'] ?? ''), ' /');
        $lines[] = 'Adres: '.($shipping['address_line_1'] ?? '');

        if ($order->is_corporate) {
            $lines[] = 'Kurumsal fatura: '.$order->company_title.' · '.$order->tax_office.' · '.$order->tax_number;
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function log(Order $order, string $text, bool $wasDryRun, array $extra = []): void
    {
        IntegrationLog::query()->create([
            'channel' => 'telegram',
            'level' => 'info',
            'action' => 'order.notify',
            'message' => $wasDryRun
                ? "Telegram dry-run: sipariş {$order->number}"
                : "Telegram gönderildi: sipariş {$order->number}",
            'context' => array_merge(['text' => $text], $extra),
            'subject_type' => $order->getMorphClass(),
            'subject_id' => $order->id,
            'was_dry_run' => $wasDryRun,
        ]);
    }
}
