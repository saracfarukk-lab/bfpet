<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\CarrierProvider;
use App\Models\Order;
use App\Models\Shipment;
use App\Support\CarrierConfig;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DhlCarrierProvider implements CarrierProvider
{
    public function __construct(
        private readonly CarrierConfig $config,
        private readonly LiveWriteGuard $guard,
    ) {}

    public function key(): string
    {
        return 'dhl';
    }

    public function label(): string
    {
        return 'DHL eCommerce';
    }

    public function isConfigured(): bool
    {
        return $this->config->isDhlEnabled();
    }

    public function testConnection(): array
    {
        if (! $this->config->isDhlEnabled()) {
            return ['ok' => false, 'message' => 'DHL entegrasyonu kapalı.'];
        }

        if ($this->usesOfflineSandbox()) {
            return ['ok' => true, 'message' => 'Offline sandbox: API anahtarı olmadan yerel dry-run gönderi üretilebilir.'];
        }

        if (! $this->guard->allows(LiveWriteGuard::CHANNEL_SHIPPING)) {
            return ['ok' => true, 'message' => 'Kimlik bilgileri kayıtlı; canlı kanal kapalı — dry-run modunda çalışır.'];
        }

        return ['ok' => true, 'message' => 'DHL kimlik bilgileri tanımlı (canlı kanal açık). Gerçek API ping sonraki sürümde genişletilir.'];
    }

    public function createShipment(Order $order, Shipment $shipment): array
    {
        if (! $this->config->isDhlEnabled()) {
            return ['ok' => false, 'error' => 'DHL kapalı.'];
        }

        if ($this->usesOfflineSandbox() || ! $this->guard->allows(LiveWriteGuard::CHANNEL_SHIPPING)) {
            return $this->createDryRunShipment($order, $shipment);
        }

        // Canlı DHL HTTP istemcisi bilinçli olarak dry-run sonrası genişletilir.
        return $this->createDryRunShipment($order, $shipment, livePlaceholder: true);
    }

    public function trackShipment(Shipment $shipment): array
    {
        if ($this->usesOfflineSandbox() || ! $this->guard->allows(LiveWriteGuard::CHANNEL_SHIPPING)) {
            return [
                'ok' => true,
                'dry_run' => true,
                'status' => $shipment->status ?: 'in_transit',
                'events' => [[
                    'status' => 'in_transit',
                    'description' => 'Dry-run takip olayı',
                    'location' => 'TR',
                    'occurred_at' => now()->toDateTimeString(),
                ]],
            ];
        }

        return [
            'ok' => true,
            'dry_run' => true,
            'status' => $shipment->status ?: 'in_transit',
            'events' => [],
        ];
    }

    private function usesOfflineSandbox(): bool
    {
        return $this->config->isDhlSandbox() && ! $this->config->hasDhlApiCredentials();
    }

    /**
     * @return array{ok: bool, dry_run: bool, external_id: string, tracking_number: string, barcode: string, label_path: string, tracking_url: string, payload: array<string, mixed>}
     */
    private function createDryRunShipment(Order $order, Shipment $shipment, bool $livePlaceholder = false): array
    {
        $tracking = 'DHL'.strtoupper(Str::random(10));
        $path = 'shipping-labels/'.$order->number.'-'.$shipment->id.'-'.$tracking.'.txt';
        $body = config('kosar.site.organization_name')." DHL ".($livePlaceholder ? 'LIVE-PLACEHOLDER' : 'DRY-RUN')." LABEL\n"
            ."Order: {$order->number}\n"
            ."Tracking: {$tracking}\n"
            .'Customer: '.$order->customerName()."\n"
            .'Generated: '.now()->toDateTimeString()."\n";

        Storage::disk('local')->put($path, $body);

        return [
            'ok' => true,
            'dry_run' => true,
            'external_id' => 'dry-'.$shipment->id.'-'.Str::lower(Str::random(6)),
            'tracking_number' => $tracking,
            'barcode' => $tracking,
            'label_path' => $path,
            'tracking_url' => 'https://www.dhl.com/tr-tr/home/tracking.html?tracking-id='.$tracking,
            'payload' => [
                'mode' => $livePlaceholder ? 'live_placeholder_dry_run' : 'offline_sandbox',
            ],
        ];
    }
}
