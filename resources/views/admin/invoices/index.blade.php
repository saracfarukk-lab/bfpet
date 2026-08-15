@extends('admin.layouts.app')

@section('title', 'Kurumsal faturalar')

@section('content')
    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Unvan</th>
                    <th>Vergi</th>
                    <th>Tutar</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="font-medium">{{ $order->number }}</td>
                        <td>{{ $order->company_title }}</td>
                        <td>{{ $order->tax_office }} · {{ $order->tax_number }}</td>
                        <td>{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.orders.invoice', $order) }}" class="text-sm text-brand-600 hover:underline">Yazdır</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Kurumsal faturalı sipariş yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
