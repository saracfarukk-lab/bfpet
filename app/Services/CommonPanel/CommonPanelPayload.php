<?php

declare(strict_types=1);

namespace App\Services\CommonPanel;

use App\Models\Order;
use App\Support\Settings\SettingsRepository;

class CommonPanelPayload
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function for(Order $order): array
    {
        $order->loadMissing('items');

        $shipping = $order->shipping_address ?? [];
        $billing = $order->billing_address ?? [];
        $addressSource = $this->hasAddress($shipping) ? $shipping : $billing;

        $items = $order->items->map(fn ($item): array => [
            'name' => (string) $item->name,
            'quantity' => max(1, (int) $item->quantity),
            'qty' => max(1, (int) $item->quantity),
            'total' => (float) $item->total,
            'sku' => (string) ($item->sku ?? ''),
        ])->values()->all();

        $qty = max(1, (int) array_sum(array_column($items, 'quantity')));
        $total = (float) $order->grand_total;
        $note = $this->note($order);

        $payload = [
            'site_origin' => $this->siteOrigin(),
            'client_order_id' => $order->id,
            'customer_name' => $order->customerName() === '—' ? '-' : $order->customerName(),
            'customer_phone' => (string) ($billing['phone'] ?? ''),
            'customer_city' => (string) ($addressSource['city'] ?? ''),
            'customer_district' => (string) ($addressSource['district'] ?? $addressSource['city'] ?? ''),
            'customer_address' => trim(implode(' ', array_filter([
                $addressSource['address_line_1'] ?? null,
                $addressSource['address_line_2'] ?? null,
                $addressSource['postcode'] ?? null,
            ]))),
            'product_name' => $this->productLine($items),
            'order_total' => $total > 0 ? $total : 0.01,
            'payment_method' => (string) ($order->payment_method_title ?: $order->payment_method),
            'order_note' => $note,
            'ip' => (string) ($order->ip_address ?? ''),
            'order_date' => ($order->placed_at ?? $order->created_at)?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'siparis_kaynagi' => (string) config('kosar.common_panel.source', 'laravel'),
            'woocommerce_id' => (int) ($order->legacy_wp_id ?? $order->id),
            'invoice_tax_id' => (string) ($order->tax_number ?? ''),
            'invoice_tax_office' => (string) ($order->tax_office ?? ''),
            'invoice_company' => (string) ($order->company_title ?: ($billing['company'] ?? '')),
            'invoice_address' => (string) ($order->invoice_address ?: ($billing['address_line_1'] ?? '')),
            'items' => $items,
            'urun_adedi' => $qty,
        ];

        if ($order->paymentCollected()) {
            $payload['payment_collected'] = 1;
            $payload['collect_on_delivery'] = 0;
        }

        return $payload;
    }

    public function siteOrigin(): string
    {
        $fromSettings = $this->settings->get('common_panel', 'site_origin');

        if (is_string($fromSettings) && $fromSettings !== '') {
            return $fromSettings;
        }

        return (string) config('kosar.common_panel.site_origin');
    }

    public function apiKey(): string
    {
        $fromSettings = $this->settings->get('common_panel', 'api_key');

        if (is_string($fromSettings) && $fromSettings !== '') {
            return $fromSettings;
        }

        return (string) config('kosar.common_panel.api_key');
    }

    public function endpoint(): string
    {
        $url = (string) config('kosar.common_panel.endpoint');

        if (! str_contains($url, 'api/receive.php')) {
            $url = rtrim($url, '/').'/api/receive.php';
        }

        return $url;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function hash(array $payload): string
    {
        unset($payload['api_key']);

        return hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function hasAddress(array $address): bool
    {
        return trim((string) ($address['address_line_1'] ?? '')) !== ''
            || trim((string) ($address['city'] ?? '')) !== '';
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function productLine(array $items): string
    {
        if ($items === []) {
            return '-';
        }

        return implode(', ', array_map(function (array $item): string {
            $name = (string) $item['name'];
            $qty = (int) $item['quantity'];

            return $qty > 1 ? sprintf('%s (x%d)', $name, $qty) : $name;
        }, $items));
    }

    private function note(Order $order): string
    {
        $note = trim((string) $order->customer_note);
        $paid = $order->isPaid() || in_array($order->status->value, ['processing', 'completed'], true);

        if (! $paid) {
            return $note;
        }

        $tag = '[Kredi kartı / online ödeme alındı — kapıda tahsilat yok]';

        if ($note === '') {
            return $tag;
        }

        if (stripos($note, 'kapıda tahsilat yok') === false) {
            return $note."\n".$tag;
        }

        return $note;
    }
}
