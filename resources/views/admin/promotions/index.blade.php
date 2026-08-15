@extends('admin.layouts.app')

@section('title', 'Otomatik kampanyalar')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-ink-500">
            Sepette otomatik uygulanan yüzde / sabit / ücretsiz kargo / al-X-bedava-Y kampanyaları. Ürün indirimleri için
            <a href="{{ route('admin.campaigns.index') }}" class="text-brand-600 hover:underline">Kampanyalar</a> ekranını kullanın.
        </p>
        <a href="{{ route('admin.promotions.create') }}" class="kg-btn-primary">Yeni kampanya</a>
    </div>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Ad</th>
                    <th>Tür</th>
                    <th>Değer</th>
                    <th>Min sepet</th>
                    <th>Öncelik</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($promotions as $promotion)
                    <tr>
                        <td class="font-medium">{{ $promotion->name }}</td>
                        <td class="text-sm text-ink-600">{{ $promotion->type }}</td>
                        <td class="text-sm">
                            @if ($promotion->type === 'buy_x_get_y')
                                {{ $promotion->buy_qty }}+{{ $promotion->free_qty }}
                            @elseif ($promotion->type === 'free_shipping')
                                —
                            @else
                                {{ $promotion->value }}
                            @endif
                        </td>
                        <td class="text-sm">{{ $promotion->min_cart !== null ? number_format((float) $promotion->min_cart, 2, ',', '.') : '—' }}</td>
                        <td>{{ $promotion->priority }}</td>
                        <td>
                            <span class="kg-badge {{ $promotion->active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                                {{ $promotion->active ? 'Aktif' : 'Pasif' }}
                            </span>
                            @if ($promotion->auto_apply)
                                <span class="kg-badge bg-sky-100 text-sky-800">Otomatik</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.promotions.edit', $promotion) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                            ·
                            <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" class="inline" data-confirm="Kampanya silinsin mi?">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm text-red-600 hover:underline">Sil</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-ink-500">Kampanya yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
