@extends('admin.layouts.app')

@section('title', 'CSV içe aktar')

@section('content')
    <div class="admin-toolbar mb-5">
        <div class="admin-page-intro">
            <h2 class="text-lg font-semibold text-ink-900">Ürün CSV içe aktarma</h2>
            <p class="text-sm text-ink-500">
                Mevcut ürünleri günceller (id veya sku), eşleşmeyenleri yeni ürün olarak oluşturur.
                Satır limiti: {{ number_format($maxRows) }}.
            </p>
        </div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.products.import.template') }}" class="kg-btn-secondary">Şablon indir</a>
            <a href="{{ route('admin.products.bulk-update') }}" class="kg-btn-secondary">Toplu güncelle</a>
            <a href="{{ route('admin.products.index') }}" class="kg-btn-secondary">Ürün listesi</a>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.products.import.store') }}" enctype="multipart/form-data" class="kg-card space-y-4 p-5 lg:col-span-2">
            @csrf
            <div>
                <label class="kg-label" for="csv">CSV dosyası</label>
                <input id="csv" type="file" name="csv" accept=".csv,text/csv,text/plain" class="kg-field" required>
                @error('csv')<p class="kg-error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" name="confirm" value="1" required>
                Dosyadaki satırları oluşturmayı / güncellemeyi onaylıyorum.
            </label>
            @error('confirm')<p class="kg-error">{{ $message }}</p>@enderror
            <button type="submit" class="kg-btn-primary">İçe aktar</button>
        </form>

        <div class="kg-card space-y-3 p-5 text-sm text-ink-600">
            <h3 class="font-medium text-ink-900">Kurallar</h3>
            <ul class="list-inside list-disc space-y-1.5">
                <li>Eşleme sırası: <code>id</code> → <code>sku</code></li>
                <li>Yeni ürün için <code>name</code> zorunlu</li>
                <li><code>brand</code>: marka adı veya id</li>
                <li><code>categories</code>: ad/slug/id, <code>|</code> ile ayırın</li>
                <li>Yeni ürün varsayılan: tip simple, durum draft (status yoksa)</li>
                <li>Toplu güncelleme CSV’si yalnızca fiyat/stok günceller; burası full import</li>
            </ul>
            <p class="pt-2 text-xs text-ink-500">Sütunlar: {{ implode(', ', $headers) }}</p>
        </div>
    </div>

    @if (session('import_errors'))
        <div class="kg-card mt-5 overflow-hidden">
            <div class="border-b border-ink-100 px-5 py-3">
                <h3 class="font-medium text-ink-900">Satır uyarıları</h3>
            </div>
            <ul class="max-h-64 space-y-1 overflow-y-auto p-5 text-sm text-amber-900">
                @foreach (session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
