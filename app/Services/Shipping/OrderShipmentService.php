<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\Shipment;
use App\Support\Audit\ActivityLogger;
use App\Services\Shipping\TrackingUrl;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class OrderShipmentService
{
    public function __construct(
        private readonly CarrierManager $carriers,
        private readonly ActivityLogger $logger,
    ) {}

    public function plan(Order $order, string $carrier = 'dhl'): Shipment
    {
        return DB::transaction(function () use ($order, $carrier): Shipment {
            $shipment = $order->shipments()->create([
                'carrier' => $carrier,
                'status' => 'planned',
                'meta' => ['planned_at' => now()->toDateTimeString()],
            ]);

            $this->logger->log('shipment.planned', "Kargo planı: {$order->number} / {$carrier}", $order);

            return $shipment;
        });
    }

    public function dispatch(Shipment $shipment): Shipment
    {
        $shipment->loadMissing('order');
        $order = $shipment->order;
        if ($order === null) {
            throw new RuntimeException('Sipariş bulunamadı.');
        }

        $provider = $this->carriers->provider($shipment->carrier === 'dhl' ? 'dhl' : 'manual');
        $result = $provider->createShipment($order, $shipment);

        if (! ($result['ok'] ?? false)) {
            throw new RuntimeException($result['error'] ?? 'Gönderi oluşturulamadı.');
        }

        $tracking = (string) ($result['tracking_number'] ?? $shipment->tracking_number ?? '');
        $meta = is_array($shipment->meta) ? $shipment->meta : [];
        $meta['dispatch'] = $result['payload'] ?? [];
        $meta['dry_run'] = (bool) ($result['dry_run'] ?? false);
        $meta['barcode'] = $result['barcode'] ?? null;

        $shipment->fill([
            'external_id' => $result['external_id'] ?? $shipment->external_id,
            'tracking_number' => $tracking !== '' ? $tracking : $shipment->tracking_number,
            'tracking_url' => $result['tracking_url']
                ?? TrackingUrl::for((string) $shipment->carrier, $tracking, $shipment->tracking_url),
            'label_path' => $result['label_path'] ?? $shipment->label_path,
            'status' => 'shipped',
            'shipped_at' => now(),
            'meta' => $meta,
            'last_synced_at' => now(),
        ])->save();

        $this->logger->log(
            'shipment.dispatched',
            "Kargo gönderildi: {$order->number} / {$shipment->tracking_number}".(($result['dry_run'] ?? false) ? ' (dry-run)' : ''),
            $order,
        );

        return $shipment->fresh();
    }

    public function sync(Shipment $shipment): Shipment
    {
        $provider = $this->carriers->provider($shipment->carrier === 'dhl' ? 'dhl' : 'manual');
        $result = $provider->trackShipment($shipment);

        if (! ($result['ok'] ?? false)) {
            throw new RuntimeException($result['error'] ?? 'Takip senkronu başarısız.');
        }

        $meta = is_array($shipment->meta) ? $shipment->meta : [];
        $meta['events'] = $result['events'] ?? [];
        $meta['dry_run'] = (bool) ($result['dry_run'] ?? false);

        if (filled($result['status'] ?? null)) {
            $shipment->status = (string) $result['status'];
            if ($shipment->status === 'delivered') {
                $shipment->delivered_at = $shipment->delivered_at ?? now();
            }
        }

        $shipment->meta = $meta;
        $shipment->last_synced_at = now();
        $shipment->save();

        $this->logger->log('shipment.synced', "Kargo sync: #{$shipment->id} → {$shipment->status}", $shipment->order);

        return $shipment->fresh();
    }
}
