@extends('admin.layouts.app')

@section('title', 'Pazaryeri siparişleri')

@section('content')
    @include('admin.marketplace._nav')

    <form method="GET" class="mb-4">
        <select name="marketplace" class="kg-field" onchange="this.form.submit()">
            <option value="">Tüm pazaryerleri</option>
            @foreach ($marketplaces as $marketplace)
                <option value="{{ $marketplace->value }}" @selected(request('marketplace') === $marketplace->value)>{{ $marketplace->label() }}</option>
            @endforeach
        </select>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Pazaryeri</th>
                    <th>Uzak sipariş</th>
                    <th>Yerel sipariş</th>
                    <th>Durum</th>
                    <th>Aktarım</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $row)
                    <tr>
                        <td>{{ $row->marketplace->label() }}</td>
                        <td class="font-mono text-xs">{{ $row->remote_order_id }}</td>
                        <td>
                            @if ($row->order)
                                <a href="{{ route('admin.orders.show', $row->order) }}" class="hover:underline">{{ $row->order->number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $row->status }}</td>
                        <td class="text-xs text-ink-500">{{ $row->imported_at?->format('d.m.Y H:i') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Pazaryeri siparişi yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
