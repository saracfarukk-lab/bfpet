@extends('admin.layouts.app')

@section('title', 'Kargo')

@section('content')
    <div class="kg-card overflow-hidden">
        <table class="kg-table">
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
                                <a href="{{ route('admin.orders.show', $shipment->order) }}" class="font-medium hover:underline">{{ $shipment->order->number }}</a>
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
                        <td>{{ $shipment->status }}</td>
                        <td class="text-ink-500">{{ $shipment->shipped_at?->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Kargo kaydı yok. Sipariş detayından takip numarası ekleyin.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $shipments->links() }}</div>
@endsection
