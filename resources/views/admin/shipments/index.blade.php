@extends('admin.layouts.app')

@section('title', 'Kargo')

@section('content')
    <x-admin.page-intro title="Kargo" :meta="'Gönderiler · '.number_format($shipments->total(), 0, ',', '.').' kayıt'" />

    <x-admin.list-card title="Liste" :meta="$shipments->firstItem() ? $shipments->firstItem().'–'.$shipments->lastItem().' / '.number_format($shipments->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Firma</th>
                    <th>Takip no</th>
                    <th>Durum</th>
                    <th>Tarih</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shipments as $shipment)
                    <tr>
                        <td>
                            @if ($shipment->order)
                                <a href="{{ route('admin.orders.show', $shipment->order) }}" class="font-medium text-brand-600 hover:underline">{{ $shipment->order->number }}</a>
                            @endif
                        </td>
                        <td>{{ config('kosar.shipping.carriers.'.$shipment->carrier, $shipment->carrier) }}</td>
                        <td>
                            @if ($shipment->tracking_url)
                                <a href="{{ $shipment->tracking_url }}" class="font-mono text-sm text-brand-600 hover:underline" target="_blank" rel="noopener">{{ $shipment->tracking_number }}</a>
                            @else
                                <span class="font-mono text-sm">{{ $shipment->tracking_number }}</span>
                            @endif
                        </td>
                        <td><span class="kg-badge bg-ink-100 text-ink-700">{{ $shipment->status }}</span></td>
                        <td class="text-ink-500 whitespace-nowrap">{{ $shipment->shipped_at?->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Kargo kaydı yok" description="Sipariş detayından takip numarası ekleyin." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $shipments->links() }}</div>
@endsection
