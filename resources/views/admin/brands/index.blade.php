@extends('admin.layouts.app')

@section('title', 'Markalar')

@section('content')
    <x-admin.page-intro title="Markalar" :meta="'Katalog markaları · '.number_format($brands->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Marka ara" class="kg-field">
            </div>
            <button type="submit" class="kg-btn-secondary">Ara</button>
            @if (request()->filled('q'))
                <a href="{{ route('admin.brands.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.brands.create') }}" class="kg-btn-primary">Yeni marka</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$brands->firstItem() ? $brands->firstItem().'–'.$brands->lastItem().' / '.number_format($brands->total(), 0, ',', '.') : '0 kayıt'">
        <x-slot:actions>
            <a href="{{ route('admin.brands.create') }}" class="kg-btn-ghost text-xs">+ Hızlı ekle</a>
        </x-slot:actions>
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Marka</th>
                    <th>Slug</th>
                    <th>Ürün</th>
                    <th>Sıra</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($brands as $brand)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $brand->name }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $brand->slug }}</td>
                        <td class="tabular-nums text-ink-600">{{ $brand->products_count }}</td>
                        <td class="text-ink-500">{{ $brand->position }}</td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.brands.edit', $brand) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="inline"
                                      data-confirm="{{ $brand->name }} silinecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Marka bulunamadı" description="İlk markayı ekleyerek kataloğu zenginleştirin.">
                        <a href="{{ route('admin.brands.create') }}" class="kg-btn-primary">Yeni marka</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $brands->links() }}</div>
@endsection
