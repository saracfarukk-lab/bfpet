@extends('admin.layouts.app')

@section('title', 'Özellikler')

@section('content')
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-ink-500">
            Ürünlerde ve varyasyonlarda kullanılan genel özellikler. WooCommerce karşılığı <span class="font-mono">pa_*</span> taksonomileridir.
        </p>
        <a href="{{ route('admin.attributes.create') }}" class="kg-btn-primary">Yeni özellik</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                            <td class="text-ink-600">{{ $attribute->values_count }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.attributes.edit', $attribute) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}"
                                          data-confirm="{{ $attribute->name }} ve tüm değerleri silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-500">Özellik bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
