@extends('admin.layouts.app')

@section('title', 'Ödemeler')

@section('content')
    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label class="kg-label text-xs">Ara</label>
            <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Sipariş no veya referans">
        </div>
        <div>
            <label class="kg-label text-xs">Durum</label>
            <select name="status" class="kg-field">
                <option value="">Tümü</option>
                @foreach (\App\Enums\PaymentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="kg-btn-secondary">Filtrele</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Sağlayıcı</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>Referans</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td class="font-medium">
                            @if ($payment->order)
                                <a href="{{ route('admin.orders.show', $payment->order) }}" class="hover:underline">{{ $payment->order->number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $payment->gateway }}{{ $payment->was_dry_run ? ' · dry-run' : '' }}</td>
                        <td>{{ \App\Support\Storefront\Money::format($payment->amount) }}</td>
                        <td><span class="kg-badge {{ $payment->status->badgeClasses() }}">{{ $payment->status->label() }}</span></td>
                        <td class="font-mono text-xs">{{ $payment->provider_reference }}</td>
                        <td class="text-right text-ink-500">{{ $payment->completed_at?->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-500">Ödeme kaydı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
