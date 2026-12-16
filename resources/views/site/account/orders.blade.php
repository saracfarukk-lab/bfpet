@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Siparişlerim</h1>
        @include('site.account._nav')
        @include('site.partials.quick-order-errors')
        @if ($orders->isEmpty())
            <p class="text-gray-500">Sipariş bulunamadı.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b text-gray-500"><th class="py-2">No</th><th>Tarih</th><th>Durum</th><th class="text-right">Tutar</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-b border-gray-100">
                                <td class="py-3"><a href="{{ route('account.orders.show', $order->number) }}" class="font-medium hover:underline">#{{ $order->number }}</a></td>
                                <td>{{ $order->placed_at?->format('d.m.Y') }}</td>
                                <td>{{ $order->status->label() }}</td>
                                <td class="text-right">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('account.orders.reorder', $order->number) }}">
                                        @csrf
                                        <button type="submit" class="text-sm text-gray-600 hover:underline">Tekrar sipariş ver</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
