@extends('admin.layouts.app')

@section('title', 'Markalar')

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-1 gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Marka ara" class="kg-field max-w-xs">
            <button type="submit" class="kg-btn-secondary">Ara</button>
        </form>

        <a href="{{ route('admin.brands.create') }}" class="kg-btn-primary">Yeni marka</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                            <td class="text-ink-600">{{ $brand->products_count }}</td>
                            <td class="text-ink-500">{{ $brand->position }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.brands.edit', $brand) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}"
                                          data-confirm="{{ $brand->name }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-ink-500">Marka bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $brands->links() }}</div>
@endsection
