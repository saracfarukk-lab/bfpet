<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\CarrierProvider;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ManualCarrierProvider implements CarrierProvider
{
    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return 'Manuel kargo';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function testConnection(): array
    {
        return ['ok' => true, 'message' => 'Manuel taşıyıcı her zaman hazırdır.'];
    }

    public function createShipment(Order $order, Shipment $shipment): array
    {
        $tracking = $shipment->tracking_number ?: ('MAN'.strtoupper(Str::random(8)));
        $path = 'shipping-labels/'.$order->number.'-'.$shipment->id.'-manual.txt';
        Storage::disk('local')->put(
            $path,
            config('kosar.site.organization_name')." Manuel Kargo Etiketi\nOrder: {$order->number}\nTracking: {$tracking}\n"
        );

        return [
            'ok' => true,
            'dry_run' => false,
            'external_id' => 'manual-'.$shipment->id,
            'tracking_number' => $tracking,
            'barcode' => $tracking,
            'label_path' => $path,
            'tracking_url' => $shipment->tracking_url,
            'payload' => ['mode' => 'manual'],
        ];
    }

    public function trackShipment(Shipment $shipment): array
    {
        return [
            'ok' => true,
            'status' => $shipment->status ?: 'shipped',
            'events' => [],
        ];
    }
}
