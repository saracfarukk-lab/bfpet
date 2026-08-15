@extends('admin.layouts.app')

@section('title', 'Pazaryeri eşlemeleri')

@section('content')
    @include('admin.marketplace._nav')

    <div class="mb-5 flex flex-wrap items-end gap-4">
        <a href="{{ route('admin.marketplace.mappings.export') }}" class="kg-btn-secondary text-sm">JSON dışa aktar</a>
        @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
            <form method="POST" action="{{ route('admin.marketplace.mappings.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label class="kg-label text-xs">JSON içe aktar</label>
                    <input type="file" name="json_file" accept=".json,application/json,text/plain" class="kg-field" required>
                </div>
                <button class="kg-btn-secondary text-sm">Yükle</button>
            </form>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-3 text-sm font-semibold text-ink-900">Kategori eşlemesi</h2>
            @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                <form method="POST" action="{{ route('admin.marketplace.mappings.categories.store') }}" class="kg-card mb-4 space-y-3 p-4">
                    @csrf
                    <select name="product_category_id" class="kg-field" required>
                        <option value="">Yerel kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select name="marketplace" class="kg-field" required>
                        @foreach ($marketplaces as $marketplace)
                            <option value="{{ $marketplace->value }}">{{ $marketplace->label() }}</option>
                        @endforeach
                    </select>
                    <input name="remote_id" class="kg-field" placeholder="Uzak kategori ID" required>
                    <input name="remote_name" class="kg-field" placeholder="Uzak kategori adı" required>
                    <button class="kg-btn-primary">Kaydet</button>
                </form>
            @endcan
            <div class="kg-card overflow-hidden">
                <table class="kg-table">
                    <thead><tr><th>Yerel</th><th>Pazaryeri</th><th>Uzak</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($categoryMaps as $map)
                            <tr>
                                <td>{{ $map->category?->name ?: '—' }}</td>
                                <td>{{ $map->marketplace->label() }}</td>
                                <td class="font-mono text-xs">{{ $map->remote_id }} · {{ $map->remote_name }}</td>
                                <td class="text-right">
                                    @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                        <form method="POST" action="{{ route('admin.marketplace.mappings.categories.destroy', $map) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-sm text-red-600 hover:underline">Sil</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-ink-500">Kategori eşlemesi yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="mb-3 text-sm font-semibold text-ink-900">Marka eşlemesi</h2>
            @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                <form method="POST" action="{{ route('admin.marketplace.mappings.brands.store') }}" class="kg-card mb-4 space-y-3 p-4">
                    @csrf
                    <select name="brand_id" class="kg-field" required>
                        <option value="">Yerel marka</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                    <select name="marketplace" class="kg-field" required>
                        @foreach ($marketplaces as $marketplace)
                            <option value="{{ $marketplace->value }}">{{ $marketplace->label() }}</option>
                        @endforeach
                    </select>
                    <input name="remote_id" class="kg-field" placeholder="Uzak marka ID" required>
                    <input name="remote_name" class="kg-field" placeholder="Uzak marka adı" required>
                    <button class="kg-btn-primary">Kaydet</button>
                </form>
            @endcan
            <div class="kg-card overflow-hidden">
                <table class="kg-table">
                    <thead><tr><th>Yerel</th><th>Pazaryeri</th><th>Uzak</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($brandMaps as $map)
                            <tr>
                                <td>{{ $map->brand?->name ?: '—' }}</td>
                                <td>{{ $map->marketplace->label() }}</td>
                                <td class="font-mono text-xs">{{ $map->remote_id }} · {{ $map->remote_name }}</td>
                                <td class="text-right">
                                    @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                        <form method="POST" action="{{ route('admin.marketplace.mappings.brands.destroy', $map) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-sm text-red-600 hover:underline">Sil</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-ink-500">Marka eşlemesi yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
