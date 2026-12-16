@extends('admin.layouts.app')

@section('title', 'Özel fiyatlar · '.$group->name)

@php
    $money = fn ($value) => $value === null || $value === '' ? '—' : \App\Support\Storefront\Money::format((float) $value);
    $canManage = auth()->user()?->can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE);
@endphp

@section('content')
    <x-admin.page-intro :title="'Özel fiyatlar: '.$group->name">
        Bu gruptaki müşteriler giriş yaptığında, burada tanımlı ürünlerde özel fiyatı görür.
        Özel fiyat olmayan ürünlerde grubun iskontosu
        ({{ (float) $group->discount_rate > 0 ? '%'.(float) $group->discount_rate : 'tanımlı değil' }})
        liste fiyatına uygulanır. Kampanya fiyatı daha düşükse her zaman en düşük fiyat geçerlidir.
        Ürün geneli fiyat, ayrı fiyatı tanımlanmamış tüm varyasyonlar için geçerlidir.
    </x-admin.page-intro>

    <div class="admin-toolbar">
        <form method="GET" class="admin-toolbar__filters flex gap-2">
            <input type="search" name="q" value="{{ $term }}" class="kg-field" placeholder="Eklemek için ürün adı veya stok kodu ara">
            <button class="kg-btn-secondary">Ara</button>
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.customer-groups.index') }}" class="kg-btn-secondary">Gruplara dön</a>
        </div>
    </div>

    @if ($term !== '')
        <x-admin.list-card title="Arama sonuçları" :meta="$results->count().' ürün'" class="mb-5">
            <table class="kg-table kg-table-dense">
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th>Liste fiyatı</th>
                        <th>Satış fiyatı</th>
                        <th class="text-right">Özel fiyat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($results as $product)
                        @php
                            $rows = collect([[null, $product->name.' (ürün geneli)', $product->regular_price, $product->effectivePrice()]])
                                ->concat($product->variations->where('is_active', true)->map(fn ($v) => [$v, '↳ '.($v->label() ?: $v->sku), $v->regular_price, $v->effectivePrice()]));
                        @endphp
                        @foreach ($rows as [$variation, $label, $regular, $effective])
                            <tr>
                                <td>
                                    {{ $label }}
                                    @if (! $variation && $product->sku)
                                        <span class="ml-1 font-mono text-xs text-ink-500">{{ $product->sku }}</span>
                                    @endif
                                </td>
                                <td class="tabular-nums">{{ $money($regular) }}</td>
                                <td class="tabular-nums">{{ $money($effective) }}</td>
                                <td class="text-right">
                                    @if ($canManage)
                                        <form method="POST" action="{{ route('admin.customer-groups.prices.store', $group) }}" class="inline-flex items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="product_variation_id" value="{{ $variation?->id }}">
                                            <input name="price" type="number" min="0" step="0.01" required class="kg-field w-28" placeholder="0,00">
                                            <button class="kg-btn-primary">Kaydet</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <x-admin.empty-row colspan="4" title="Ürün bulunamadı" description="Farklı bir ad veya stok kodu deneyin." />
                    @endforelse
                </tbody>
            </table>
        </x-admin.list-card>
    @endif

    <x-admin.list-card title="Tanımlı özel fiyatlar" :meta="$prices->total().' kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Varyasyon</th>
                    <th>Liste fiyatı</th>
                    <th>Özel fiyat</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prices as $row)
                    <tr>
                        <td>{{ $row->product?->name }}</td>
                        <td>{{ $row->variation ? ($row->variation->label() ?: $row->variation->sku) : 'Tümü' }}</td>
                        <td class="tabular-nums">{{ $money($row->variation?->regular_price ?? $row->product?->regular_price) }}</td>
                        <td class="tabular-nums">
                            @if ($canManage)
                                <form method="POST" action="{{ route('admin.customer-groups.prices.store', $group) }}" class="inline-flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $row->product_id }}">
                                    <input type="hidden" name="product_variation_id" value="{{ $row->product_variation_id }}">
                                    <input name="price" type="number" min="0" step="0.01" required value="{{ $row->price }}" class="kg-field w-28">
                                    <button class="text-sm font-medium text-brand-600 hover:underline">Güncelle</button>
                                </form>
                            @else
                                {{ $money($row->price) }}
                            @endif
                        </td>
                        <td class="text-right">
                            @if ($canManage)
                                <form method="POST" action="{{ route('admin.customer-groups.prices.destroy', [$group, $row]) }}" class="inline" data-confirm="Özel fiyat silinecek.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-sm text-red-600 hover:underline">Sil</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Özel fiyat yok" description="Yukarıdan ürün arayıp fiyat girin." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $prices->links() }}</div>
@endsection
