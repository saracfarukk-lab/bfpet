@extends('admin.layouts.app')

@section('title', 'Özellikler')

@section('content')
    <x-admin.page-intro title="Özellikler">
        Ürün ve varyasyon özellikleri · WooCommerce <span class="font-mono text-xs">pa_*</span> taksonomileri
    </x-admin.page-intro>

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.attributes.create') }}" class="kg-btn-primary">Yeni özellik</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$attributes->count().' özellik'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Özellik</th>
                    <th>Slug</th>
                    <th>WooCommerce taksonomisi</th>
                    <th>Tür</th>
                    <th>Değer</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attributes as $attribute)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $attribute->name }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $attribute->slug }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $attribute->legacy_taxonomy ?? '—' }}</td>
                        <td class="text-ink-600">{{ $attribute->type }}</td>
                        <td class="tabular-nums text-ink-600">{{ $attribute->values_count }}</td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.attributes.edit', $attribute) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" class="inline"
                                      data-confirm="{{ $attribute->name }} ve tüm değerleri silinecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Özellik bulunamadı" description="İlk özelliği ekleyin.">
                        <a href="{{ route('admin.attributes.create') }}" class="kg-btn-primary">Yeni özellik</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
@endsection
