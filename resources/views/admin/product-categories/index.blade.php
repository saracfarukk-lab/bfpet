@extends('admin.layouts.app')

@section('title', 'Ürün kategorileri')

@section('content')
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-ink-500">
            Kategori adresleri ağaç yapısından üretilir: <span class="font-mono">/urun-kategori/ust/alt/</span>
        </p>
        <a href="{{ route('admin.product-categories.create') }}" class="kg-btn-primary">Yeni kategori</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Adres</th>
                        <th>Ürün</th>
                        <th>Durum</th>
                        <th class="text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <span style="padding-left: {{ $category->depth * 1.25 }}rem"
                                      class="font-medium text-ink-900">
                                    @if ($category->depth > 0)<span class="text-ink-300">└ </span>@endif
                                    {{ $category->name }}
                                </span>
                            </td>
                            <td class="font-mono text-xs text-ink-500">{{ $category->url() }}</td>
                            <td class="text-ink-600">{{ $category->products_count }}</td>
                            <td>
                                @if ($category->is_visible)
                                    <span class="kg-badge bg-emerald-100 text-emerald-800">görünür</span>
                                @else
                                    <span class="kg-badge bg-ink-100 text-ink-600">gizli</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.product-categories.edit', $category) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.product-categories.destroy', $category) }}"
                                          data-confirm="{{ $category->name }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-ink-500">Kategori bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
