@extends('admin.layouts.app')

@section('title', 'Ürün etiketleri')

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-1 gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Etiket ara" class="kg-field max-w-xs">
            <button type="submit" class="kg-btn-secondary">Ara</button>
        </form>

        <a href="{{ route('admin.product-tags.create') }}" class="kg-btn-primary">Yeni etiket</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                            <td class="font-mono text-xs text-ink-500">{{ $tag->url() }}</td>
                            <td class="text-ink-600">{{ $tag->products_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.product-tags.edit', $tag) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.product-tags.destroy', $tag) }}"
                                          data-confirm="{{ $tag->name }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-ink-500">Etiket bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $tags->links() }}</div>
@endsection
