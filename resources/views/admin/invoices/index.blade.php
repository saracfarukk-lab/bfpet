@extends('admin.layouts.app')

@section('title', 'Kurumsal faturalar')

@section('content')
    <x-admin.page-intro title="Kurumsal fatura" :meta="'Kurumsal faturalı siparişler · '.number_format($orders->total(), 0, ',', '.').' kayıt'" />

    <x-admin.list-card title="Liste" :meta="$orders->firstItem() ? $orders->firstItem().'–'.$orders->lastItem().' / '.number_format($orders->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Unvan</th>
                    <th>Vergi</th>
                    <th>Tutar</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="font-medium">{{ $order->number }}</td>
                        <td>{{ $order->company_title }}</td>
                        <td class="text-sm text-ink-600">{{ $order->tax_office }} · {{ $order->tax_number }}</td>
                        <td class="tabular-nums">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.orders.invoice', $order) }}" class="kg-btn-ghost px-2 py-1 text-xs">Yazdır</a>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Kurumsal faturalı sipariş yok" />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
