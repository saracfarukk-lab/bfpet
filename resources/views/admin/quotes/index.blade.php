@extends('admin.layouts.app')

@section('title', 'Toplu alım teklifleri')

@section('content')
    @include('admin.quotes._nav')

    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label class="kg-label text-xs">Ara</label>
            <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Referans, ad, e-posta">
        </div>
        <div>
            <label class="kg-label text-xs">Durum</label>
            <select name="status" class="kg-field">
                <option value="">Tümü</option>
                @foreach ($statuses as $status)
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
                    <th>Referans</th>
                    <th>Müşteri</th>
                    <th>Ürün</th>
                    <th>Adet</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($quotes as $quote)
                    <tr>
                        <td class="font-medium">{{ $quote->reference }}</td>
                        <td>{{ $quote->name }}<div class="text-xs text-ink-500">{{ $quote->email }}</div></td>
                        <td>{{ $quote->product?->name ?? '—' }}</td>
                        <td>{{ $quote->quantity }}</td>
                        <td><span class="kg-badge {{ $quote->status->badgeClasses() }}">{{ $quote->status->label() }}</span></td>
                        <td class="text-right"><a href="{{ route('admin.quotes.show', $quote) }}" class="text-sm text-brand-600 hover:underline">Aç</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-500">Teklif yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $quotes->links() }}</div>
@endsection
