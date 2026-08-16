@extends('admin.layouts.app')

@section('title', 'Toplu alım teklifleri')

@section('content')
    @include('admin.quotes._nav')

    <x-admin.page-intro title="Toplu alım teklifleri" :meta="'Teklif talepleri · '.number_format($quotes->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.quotes.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.quotes.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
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
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Referans, ad, e-posta">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.quotes.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
    </div>

    <x-admin.list-card title="Liste" :meta="$quotes->firstItem() ? $quotes->firstItem().'–'.$quotes->lastItem().' / '.number_format($quotes->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Referans</th>
                    <th>Müşteri</th>
                    <th>Ürün</th>
                    <th>Adet</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($quotes as $quote)
                    <tr>
                        <td class="font-medium">{{ $quote->reference }}</td>
                        <td>{{ $quote->name }}<div class="text-xs text-ink-500">{{ $quote->email }}</div></td>
                        <td>{{ $quote->product?->name ?? '—' }}</td>
                        <td class="tabular-nums">{{ $quote->quantity }}</td>
                        <td><span class="kg-badge {{ $quote->status->badgeClasses() }}">{{ $quote->status->label() }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('admin.quotes.show', $quote) }}" class="kg-btn-ghost px-2 py-1 text-xs">Aç</a>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Teklif yok" description="Bekleyen toplu alım talebi bulunmuyor." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $quotes->links() }}</div>
@endsection
