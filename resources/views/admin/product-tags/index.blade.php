@extends('admin.layouts.app')

@section('title', 'Ürün etiketleri')

@section('content')
    <x-admin.page-intro title="Ürün etiketleri" :meta="'Etiket arşivleri · '.number_format($tags->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Etiket ara" class="kg-field">
            </div>
            <button type="submit" class="kg-btn-secondary">Ara</button>
            @if (request()->filled('q'))
                <a href="{{ route('admin.product-tags.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.product-tags.create') }}" class="kg-btn-primary">Yeni etiket</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$tags->firstItem() ? $tags->firstItem().'–'.$tags->lastItem().' / '.number_format($tags->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Etiket</th>
                    <th>Adres</th>
                    <th>Ürün</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tags as $tag)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $tag->name }}</td>
                        <td class="max-w-[16rem] truncate font-mono text-xs text-ink-500">{{ $tag->url() }}</td>
                        <td class="tabular-nums text-ink-600">{{ $tag->products_count }}</td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.product-tags.edit', $tag) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.product-tags.destroy', $tag) }}" class="inline"
                                      data-confirm="{{ $tag->name }} silinecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="4" title="Etiket bulunamadı" description="İlk etiketi ekleyin.">
                        <a href="{{ route('admin.product-tags.create') }}" class="kg-btn-primary">Yeni etiket</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $tags->links() }}</div>
@endsection
