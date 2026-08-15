@extends('admin.layouts.app')

@section('title', 'Kampanyalar')

@section('content')
    <p class="mb-6 max-w-2xl text-sm text-ink-500">
        Kampanyalar ürün indirim fiyatı ve öne çıkarma alanlarını toplu yönetir.
        Sepette otomatik indirimler için
        <a href="{{ route('admin.promotions.index') }}" class="text-brand-600 hover:underline">Otomatik kampanyalar</a>,
        kuponlar ayrı menüdedir.
    </p>

    <div class="mb-5 flex flex-wrap gap-2 text-sm">
        @foreach (['active' => 'Aktif indirim', 'scheduled' => 'Zamanlanmış', 'expired' => 'Süresi biten', 'featured' => 'Öne çıkan', 'all' => 'Tüm ürünler'] as $key => $label)
            <a href="{{ route('admin.campaigns.index', ['tab' => $key]) }}"
               @class(['rounded-lg px-3 py-1.5', 'bg-ink-900 text-white' => $tab === $key, 'bg-ink-100 text-ink-700' => $tab !== $key])>
                {{ $label }}
                @if (isset($counts[$key]))
                    <span class="ml-1 text-xs opacity-70">{{ $counts[$key] }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="min-w-56 flex-1">
            <label class="kg-label text-xs">Ara</label>
            <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Ad veya SKU">
        </div>
        <button class="kg-btn-secondary">Filtrele</button>
    </form>

    <form id="campaign-selection" method="POST" action="{{ route('admin.campaigns.apply') }}" class="kg-card mb-5 grid gap-3 p-4 lg:grid-cols-4">
        @csrf
        <div>
            <label class="kg-label text-xs">İndirim %</label>
            <input name="percent" type="number" min="1" max="90" step="1" class="kg-field" placeholder="10">
        </div>
        <div>
            <label class="kg-label text-xs">Başlangıç</label>
            <input name="sale_starts_at" type="datetime-local" class="kg-field">
        </div>
        <div>
            <label class="kg-label text-xs">Bitiş</label>
            <input name="sale_ends_at" type="datetime-local" class="kg-field">
        </div>
        <p class="lg:col-span-4 text-xs text-ink-500">Yüzde, listedeki işaretli ürünlerin normal fiyatına uygulanır.</p>
        @error('product_ids')<p class="kg-error lg:col-span-4">{{ $message }}</p>@enderror
        @error('percent')<p class="kg-error lg:col-span-4">{{ $message }}</p>@enderror
        @error('sale_ends_at')<p class="kg-error lg:col-span-4">{{ $message }}</p>@enderror
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th class="w-10"><input type="checkbox" data-check-all></th>
                    <th>Ürün</th>
                    <th>Normal</th>
                    <th>İndirim</th>
                    <th>Pencere</th>
                    <th>Öne çıkan</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><input form="campaign-selection" type="checkbox" name="product_ids[]" value="{{ $product->id }}"></td>
                        <td>
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-medium hover:underline">{{ $product->name }}</a>
                            <div class="text-xs text-ink-500">{{ $product->sku }}</div>
                        </td>
                        <td>{{ $product->regular_price !== null ? \App\Support\Storefront\Money::format((float) $product->regular_price) : '—' }}</td>
                        <td>
                            @if ($product->isOnSale())
                                <span class="font-medium">{{ \App\Support\Storefront\Money::format((float) $product->sale_price) }}</span>
                                <span class="text-xs text-ink-500">%{{ $product->discountPercentage() }}</span>
                            @elseif ($product->sale_price)
                                {{ \App\Support\Storefront\Money::format((float) $product->sale_price) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-xs text-ink-500">
                            {{ $product->sale_starts_at?->format('d.m.Y H:i') ?? '—' }}
                            →
                            {{ $product->sale_ends_at?->format('d.m.Y H:i') ?? '—' }}
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.campaigns.feature', $product) }}">
                                @csrf
                                <button class="text-sm text-brand-600 hover:underline">{{ $product->is_featured ? 'Kaldır' : 'Öne çıkar' }}</button>
                            </form>
                        </td>
                        <td class="text-right">
                            <a href="{{ $product->url() }}" class="text-sm text-ink-500 hover:underline" target="_blank" rel="noopener">Vitrin</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-ink-500">Kayıt yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4 flex flex-wrap gap-3">
        <button form="campaign-selection" type="submit" class="kg-btn-primary">Seçilenlere indirim uygula</button>
        <button form="campaign-selection" type="submit" formaction="{{ route('admin.campaigns.end') }}" class="kg-btn-secondary" data-confirm="Seçilen ürünlerde indirim kaldırılacak.">İndirimi bitir</button>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection
