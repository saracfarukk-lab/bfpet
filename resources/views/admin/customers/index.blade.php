@extends('admin.layouts.app')

@section('title', 'Müşteriler')

@section('content')
    <form method="GET" class="mb-5 flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" class="kg-field max-w-xs" placeholder="Ad, e-posta, telefon">
        <button class="kg-btn-secondary">Ara</button>
    </form>
    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead><tr><th>Müşteri</th><th>E-posta</th><th>Sipariş</th><th>Durum</th><th></th></tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td class="font-medium">{{ $customer->fullName() }}</td>
                        <td>{{ $customer->email }}</td>
                        <td>{{ $customer->orders_count }}</td>
                        <td>{{ $customer->is_active ? 'Aktif' : 'Pasif' }}</td>
                        <td class="text-right"><a href="{{ route('admin.customers.show', $customer) }}" class="text-sm text-brand-600 hover:underline">Aç</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Müşteri yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
