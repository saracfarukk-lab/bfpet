@extends('admin.layouts.app')

@section('title', 'Toplu Güncelleme')

@section('content')
    <p class="mb-6 max-w-3xl text-sm text-ink-500">
        Filtreye uyan ürünlere durum, marka, fiyat veya stok değişikliklerini toplu uygulayın. Önce eşleşen adedi kontrol edin, sonra onaylayın.
    </p>

    <form method="POST" action="{{ route('admin.products.bulk-update.apply') }}" class="space-y-6" data-bulk-form data-preview-url="{{ route('admin.products.bulk-update.preview') }}">
        @csrf

        <section class="kg-card space-y-4 p-5">
            <h2 class="text-base font-semibold text-ink-900">1. Hedef filtre</h2>
            <div class="grid gap-4 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label class="kg-label">Ara</label>
                    <input type="search" name="q" value="{{ old('q') }}" class="kg-field" placeholder="Ad, SKU, slug">
                </div>
                <div>
                    <label class="kg-label">Durum</label>
                    <select name="filter_status" class="kg-field">
                        <option value="">Tümü</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('filter_status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="kg-label">Marka</label>
                    <select name="filter_brand_id" class="kg-field">
                        <option value="">Tümü</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) old('filter_brand_id') === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label class="kg-label">Kategori</label>
                    <select name="filter_category_id" class="kg-field">
                        <option value="">Tümü</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('filter_category_id') === $category->id)>
                                {{ str_repeat('— ', $category->depth) }}{{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" class="kg-btn-secondary" data-bulk-preview>Eşleşenleri say</button>
                <p class="text-sm text-ink-600" data-bulk-count>Henüz sayılmadı.</p>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5">
            <h2 class="text-base font-semibold text-ink-900">2. Uygulanacak değişiklikler</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <div>
                    <label class="kg-label">Yeni durum</label>
                    <select name="status" class="kg-field">
                        <option value="">Değiştirme</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="kg-label">Yeni marka</label>
                    <select name="brand_id" class="kg-field">
                        <option value="">Değiştirme</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) old('brand_id') === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="kg-label">Kategori ekle</label>
                    <select name="category_id" class="kg-field">
                        <option value="">Ekleme</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>
                                {{ str_repeat('— ', $category->depth) }}{{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="kg-label">Normal fiyat</label>
                    <input type="number" step="0.01" min="0" name="regular_price" value="{{ old('regular_price') }}" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">İndirimli fiyat</label>
                    <input type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price') }}" class="kg-field">
                </div>
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="clear_sale" value="1" @checked(old('clear_sale'))>
                        İndirimi kaldır
                    </label>
                </div>
                <div>
                    <label class="kg-label">Stok adedi</label>
                    <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity') }}" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">Stok durumu</label>
                    <select name="stock_status" class="kg-field">
                        <option value="">Değiştirme</option>
                        @foreach ($stockStatuses as $status)
                            <option value="{{ $status->value }}" @selected(old('stock_status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="kg-card space-y-4 p-5">
            <h2 class="text-base font-semibold text-ink-900">3. Onay</h2>
            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" name="confirm" value="1" required>
                Bu değişiklikleri eşleşen tüm ürünlere uygulamayı onaylıyorum.
            </label>
            <button type="submit" class="kg-btn-primary">Toplu güncelle</button>
            <a href="{{ route('admin.products.index') }}" class="ml-3 text-sm text-ink-500 hover:underline">Ürün listesine dön</a>
        </section>
    </form>

    <section class="kg-card mt-6 space-y-4 p-5">
        <h2 class="text-base font-semibold text-ink-900">CSV ile güncelle</h2>
        <p class="text-sm text-ink-500">
            Başlık satırı: <code>id</code> veya <code>sku</code>, isteğe bağlı <code>regular_price</code>, <code>sale_price</code>, <code>stock_quantity</code>, <code>status</code>.
        </p>
        <form method="POST" action="{{ route('admin.products.bulk-update.csv') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="kg-label">CSV dosyası</label>
                <input type="file" name="csv" accept=".csv,text/csv,text/plain" class="kg-field" required>
                @error('csv')<p class="kg-error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" name="confirm" value="1" required>
                CSV satırlarındaki ürünleri güncellemeyi onaylıyorum.
            </label>
            <button type="submit" class="kg-btn-secondary">CSV uygula</button>
        </form>
    </section>
@endsection
