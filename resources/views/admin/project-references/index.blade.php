@extends('admin.layouts.app')

@section('title', 'Referans projeler')

@section('content')
    <x-admin.page-intro title="Referans projeler" :meta="'Vitrin referansları · '.number_format($items->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.project-references.create') }}" class="kg-btn-primary">Yeni referans</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$items->firstItem() ? $items->firstItem().'–'.$items->lastItem().' / '.number_format($items->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Başlık</th>
                    <th>Müşteri</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td class="font-medium">{{ $item->title }}</td>
                        <td>{{ $item->client ?: '—' }}</td>
                        <td>
                            <span class="kg-badge {{ $item->is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                                {{ $item->is_published ? 'Yayında' : 'Taslak' }}
                            </span>
                        </td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.project-references.edit', $item) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.project-references.destroy', $item) }}" class="inline" data-confirm="Silinsin mi?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="4" title="Referans yok" description="İlk referans projeyi ekleyin.">
                        <a href="{{ route('admin.project-references.create') }}" class="kg-btn-primary">Yeni referans</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
