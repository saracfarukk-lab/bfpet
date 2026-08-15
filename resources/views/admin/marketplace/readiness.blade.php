@extends('admin.layouts.app')

@section('title', 'Pazaryeri hazırlık')

@section('content')
    @include('admin.marketplace._nav')

    <div class="mb-4 flex flex-wrap gap-3 text-sm">
        <span class="rounded-lg bg-emerald-50 px-3 py-1.5 text-emerald-800">Hazır (örnek): {{ $summary['ready'] }}</span>
        <span class="rounded-lg bg-amber-50 px-3 py-1.5 text-amber-900">Eksik (örnek): {{ $summary['not_ready'] }}</span>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="SKU / barkod / ad">
        <select name="filter" class="kg-field">
            <option value="all" @selected($filter === 'all')>Tümü</option>
            <option value="missing_barcode" @selected($filter === 'missing_barcode')>Barkodsuz</option>
            <option value="missing_brand" @selected($filter === 'missing_brand')>Markasız</option>
            <option value="missing_category" @selected($filter === 'missing_category')>Kategorisiz</option>
        </select>
        <button class="kg-btn-secondary">Filtrele</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Skor</th>
                    <th>Durum</th>
                    <th>Eksikler</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>
                            <a href="{{ route('admin.products.edit', $row['product']) }}" class="hover:underline">{{ $row['product']->name }}</a>
                            <div class="font-mono text-xs text-ink-500">{{ $row['product']->sku }}</div>
                        </td>
                        <td>{{ $row['score'] }}%</td>
                        <td>
                            @if ($row['ready'])
                                <span class="kg-badge bg-emerald-100 text-emerald-800">Hazır</span>
                            @else
                                <span class="kg-badge bg-amber-100 text-amber-800">Eksik</span>
                            @endif
                        </td>
                        <td class="text-xs text-ink-600">{{ $row['missing'] === [] ? '—' : implode(', ', $row['missing']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-ink-500">Ürün yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endsection
