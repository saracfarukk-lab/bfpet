@extends('admin.layouts.app')

@section('title', 'Ödemeler')

@section('content')
    <x-admin.page-intro title="Ödemeler" :meta="'Ödeme kayıtları · '.number_format($payments->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.payments.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach (\App\Enums\PaymentStatus::cases() as $status)
            <a href="{{ route('admin.payments.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
               @class(['admin-status-chip', 'is-active' => request('status') === $status->value])>
                {{ $status->label() }}
            </a>
        @endforeach
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Sipariş no veya referans">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.payments.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
    </div>

    <x-admin.list-card title="Liste" :meta="$payments->firstItem() ? $payments->firstItem().'–'.$payments->lastItem().' / '.number_format($payments->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Sağlayıcı</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>Referans</th>
                    <th>Tarih</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td class="font-medium">
                            @if ($payment->order)
                                <a href="{{ route('admin.orders.show', $payment->order) }}" class="text-brand-600 hover:underline">{{ $payment->order->number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $payment->gateway }}{{ $payment->was_dry_run ? ' · dry-run' : '' }}</td>
                        <td class="tabular-nums">{{ \App\Support\Storefront\Money::format($payment->amount) }}</td>
                        <td><span class="kg-badge {{ $payment->status->badgeClasses() }}">{{ $payment->status->label() }}</span></td>
                        <td class="font-mono text-xs text-ink-500">{{ $payment->provider_reference }}</td>
                        <td class="whitespace-nowrap text-ink-500">{{ $payment->completed_at?->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Ödeme kaydı yok" description="Filtreleri temizleyip yeniden deneyin." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
