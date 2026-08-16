@extends('admin.layouts.app')

@section('title', 'Otomatik kampanyalar')

@section('content')
    <x-admin.page-intro title="Otomatik kampanyalar">
        Sepette otomatik uygulanan kampanyalar. Ürün indirimleri için
        <a href="{{ route('admin.campaigns.index') }}" class="font-medium text-brand-600 hover:underline">Kampanyalar</a>
        ekranını kullanın.
    </x-admin.page-intro>

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.promotions.create') }}" class="kg-btn-primary">Yeni kampanya</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$promotions->count().' kampanya'">
        <table class="kg-table kg-table-dense">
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
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.promotions.edit', $promotion) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" class="inline" data-confirm="Kampanya silinsin mi?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="7" title="Kampanya yok" description="İlk otomatik kampanyayı oluşturun.">
                        <a href="{{ route('admin.promotions.create') }}" class="kg-btn-primary">Yeni kampanya</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
@endsection
