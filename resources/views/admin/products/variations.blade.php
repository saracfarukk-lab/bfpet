@extends('admin.layouts.app')

@section('title', 'Varyasyonlar · '.$product->name)

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-brand-600 hover:underline">← {{ $product->name }}</a>
        <span class="font-mono text-xs text-ink-500">{{ $product->url() }}</span>
    </div>

    @if ($variationAttributes->isEmpty())
        <div class="kg-card mb-5 p-5 text-sm text-amber-800">
            Varyasyon üretebilmek için üründe en az bir özelliği “Varyasyon için kullan” olarak işaretleyin.
        </div>
    @else
        <form method="POST" action="{{ route('admin.products.variations.store', $product) }}" class="kg-card mb-5 space-y-4 p-6">
            @csrf
            <h2 class="text-sm font-semibold text-ink-900">Yeni varyasyon</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($variationAttributes as $attribute)
                    <div>
                        <label class="kg-label">{{ $attribute->displayName() }}</label>
                        <select name="attribute_values[{{ $attribute->attribute?->legacy_taxonomy ?? $attribute->attribute?->slug ?? $attribute->custom_name }}]"
                                required class="kg-field">
                            <option value="">Seçin</option>
                            @foreach ($attribute->displayValues() as $value)
                                <option value="{{ $value }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div>
                    <label class="kg-label">SKU</label>
                    <input name="sku" type="text" maxlength="120" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">Fiyat (₺)</label>
                    <input name="regular_price" type="number" min="0" step="0.01" class="kg-field" @disabled(! ($canPrice ?? false))>
                </div>
                <div>
                    <label class="kg-label">İndirimli fiyat</label>
                    <input name="sale_price" type="number" min="0" step="0.01" class="kg-field" @disabled(! ($canPrice ?? false))>
                </div>
                <div>
                    <label class="kg-label">Stok</label>
                    <input name="stock_quantity" type="number" value="0" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">Stok durumu</label>
                    <select name="stock_status" class="kg-field">
                        @foreach ($stockStatuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="kg-btn-primary">Varyasyon ekle</button>
        </form>
    @endif

    <form method="POST" action="{{ route('admin.products.variations.update', $product) }}">
        @csrf
        @method('PUT')

        <div class="kg-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Özellikler</th>
                            <th>SKU</th>
                            <th>Fiyat</th>
                            <th>İndirim</th>
                            <th>Stok</th>
                            <th>Durum</th>
                            <th>Aktif</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($product->variations as $index => $variation)
                            <tr>
                                <td class="font-medium text-ink-900">
                                    {{ $variation->label() ?: '—' }}
                                    <input type="hidden" name="variations[{{ $index }}][id]" value="{{ $variation->id }}">
                                    <input type="hidden" name="variations[{{ $index }}][position]" value="{{ $variation->position }}">
                                </td>
                                <td>
                                    <input name="variations[{{ $index }}][sku]" type="text" value="{{ $variation->sku }}" class="kg-field min-w-32">
                                </td>
                                <td>
                                    <input name="variations[{{ $index }}][regular_price]" type="number" min="0" step="0.01"
                                           value="{{ $variation->regular_price }}" class="kg-field w-28" @disabled(! ($canPrice ?? false))>
                                </td>
                                <td>
                                    <input name="variations[{{ $index }}][sale_price]" type="number" min="0" step="0.01"
                                           value="{{ $variation->sale_price }}" class="kg-field w-28" @disabled(! ($canPrice ?? false))>
                                </td>
                                <td>
                                    <input name="variations[{{ $index }}][stock_quantity]" type="number"
                                           value="{{ $variation->stock_quantity }}" class="kg-field w-24">
                                </td>
                                <td>
                                    <select name="variations[{{ $index }}][stock_status]" class="kg-field">
                                        @foreach ($stockStatuses as $status)
                                            <option value="{{ $status->value }}" @selected($variation->stock_status === $status)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="hidden" name="variations[{{ $index }}][is_active]" value="0">
                                    <input type="checkbox" name="variations[{{ $index }}][is_active]" value="1" @checked($variation->is_active)
                                           class="h-4 w-4 rounded border-ink-300 text-brand-600">
                                </td>
                                <td>
                                    <button type="submit" form="delete-variation-{{ $variation->id }}"
                                            class="text-sm text-red-600 hover:underline">Sil</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-ink-500">Henüz varyasyon yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($product->variations->isNotEmpty())
            <button type="submit" class="kg-btn-primary mt-4">Toplu kaydet</button>
        @endif
    </form>

    @foreach ($product->variations as $variation)
        <form id="delete-variation-{{ $variation->id }}" method="POST"
              action="{{ route('admin.products.variations.destroy', [$product, $variation]) }}"
              data-confirm="Bu varyasyon silinecek. Onaylıyor musunuz?">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection
