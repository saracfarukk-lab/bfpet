@extends('admin.layouts.app')

@section('title', 'Pazaryeri özellik eşlemeleri')

@section('content')
    @include('admin.marketplace._nav')

    @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
        <form method="POST" action="{{ route('admin.marketplace.attributes.store') }}" class="kg-card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div>
                <label class="kg-label text-xs">Pazaryeri</label>
                <select name="marketplace" class="kg-field" required>
                    @foreach ($marketplaces as $marketplace)
                        <option value="{{ $marketplace->value }}">{{ $marketplace->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label text-xs">Uzak kategori ID</label>
                <input name="remote_category_id" class="kg-field" required>
            </div>
            <div>
                <label class="kg-label text-xs">Özellik ID</label>
                <input name="attribute_remote_id" class="kg-field" required>
            </div>
            <div>
                <label class="kg-label text-xs">Özellik adı</label>
                <input name="attribute_name" class="kg-field" required>
            </div>
            <div>
                <label class="kg-label text-xs">Değer ID</label>
                <input name="value_remote_id" class="kg-field">
            </div>
            <div>
                <label class="kg-label text-xs">Değer metni</label>
                <input name="value_text" class="kg-field">
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_required" value="1">
                Zorunlu
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="allows_custom_value" value="1">
                Özel değere izin
            </label>
            <div class="flex items-end">
                <button class="kg-btn-primary">Kaydet</button>
            </div>
        </form>
    @endcan

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="marketplace" class="kg-field">
            <option value="">Tüm pazaryerleri</option>
            @foreach ($marketplaces as $marketplace)
                <option value="{{ $marketplace->value }}" @selected(request('marketplace') === $marketplace->value)>{{ $marketplace->label() }}</option>
            @endforeach
        </select>
        <input name="remote_category_id" value="{{ request('remote_category_id') }}" class="kg-field" placeholder="Uzak kategori ID">
        <button class="kg-btn-secondary">Filtrele</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Pazaryeri</th>
                    <th>Kategori</th>
                    <th>Özellik</th>
                    <th>Varsayılan</th>
                    <th>Zorunlu</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attributes as $attribute)
                    <tr>
                        <td>{{ $attribute->marketplace->label() }}</td>
                        <td class="font-mono text-xs">{{ $attribute->remote_category_id }}</td>
                        <td>
                            {{ $attribute->attribute_name }}
                            <div class="font-mono text-xs text-ink-500">{{ $attribute->attribute_remote_id }}</div>
                        </td>
                        <td class="text-xs">{{ $attribute->value_remote_id ?: $attribute->value_text ?: '—' }}</td>
                        <td>{{ $attribute->is_required ? 'Evet' : 'Hayır' }}</td>
                        <td class="text-right">
                            @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                <form method="POST" action="{{ route('admin.marketplace.attributes.destroy', $attribute) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-sm text-red-600 hover:underline">Sil</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-500">Özellik eşlemesi yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $attributes->links() }}</div>
@endsection
