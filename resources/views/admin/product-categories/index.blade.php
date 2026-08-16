@extends('admin.layouts.app')

@section('title', 'Ürün kategorileri')

@section('content')
    <x-admin.page-intro title="Ürün kategorileri">
        Ağaç adresleri: <span class="font-mono text-xs text-ink-600">/urun-kategori/ust/alt/</span>
        · {{ $categories->count() }} kategori
    </x-admin.page-intro>

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.product-categories.create') }}" class="kg-btn-primary">Yeni kategori</a>
        </div>
    </div>

    <x-admin.list-card title="Ağaç" :meta="$categories->count().' kategori'">
        <table class="kg-table kg-table-dense">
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
                        <td class="max-w-[16rem] truncate font-mono text-xs text-ink-500">{{ $category->url() }}</td>
                        <td class="tabular-nums text-ink-600">{{ $category->products_count }}</td>
                        <td>
                            @if ($category->is_visible)
                                <span class="kg-badge bg-emerald-100 text-emerald-800">görünür</span>
                            @else
                                <span class="kg-badge bg-ink-100 text-ink-600">gizli</span>
                            @endif
                        </td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.product-categories.edit', $category) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.product-categories.destroy', $category) }}" class="inline"
                                      data-confirm="{{ $category->name }} silinecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Kategori bulunamadı" description="İlk kategoriyi ekleyin.">
                        <a href="{{ route('admin.product-categories.create') }}" class="kg-btn-primary">Yeni kategori</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
@endsection
