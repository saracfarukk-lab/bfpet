@extends('admin.layouts.app')

@section('title', $account->label)

@section('content')
    @include('admin.marketplace._nav')

    <form method="POST" action="{{ route('admin.marketplace.update', $account) }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')

        <div>
            <label class="kg-label">Etiket</label>
            <input name="label" value="{{ old('label', $account->label) }}" class="kg-field" required>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="kg-label">Fiyat marjı</label>
                <input name="price_markup" type="number" step="0.01" min="0" value="{{ old('price_markup', $account->price_markup) }}" class="kg-field" required>
            </div>
            <div>
                <label class="kg-label">Marj türü</label>
                <select name="price_markup_type" class="kg-field">
                    <option value="percent" @selected(old('price_markup_type', $account->price_markup_type) === 'percent')>Yüzde</option>
                    <option value="fixed" @selected(old('price_markup_type', $account->price_markup_type) === 'fixed')>Sabit tutar</option>
                </select>
            </div>
        </div>

        <div>
            <label class="kg-label">KDV oranı</label>
            <input name="vat_rate" type="number" min="0" max="20" value="{{ old('vat_rate', $account->vat_rate) }}" class="kg-field" required>
            <p class="mt-1 text-xs text-ink-500">Trendyol’da 8→10, 18→20 olarak düzeltilir.</p>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="include_tax" value="0">
            <input type="checkbox" name="include_tax" value="1" @checked(old('include_tax', $account->include_tax))>
            Fiyata KDV ekle
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active))>
            Hesap aktif
        </label>
        @if ($account->marketplace->supportsProductApi())
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="sync_price_stock" value="0">
                <input type="checkbox" name="sync_price_stock" value="1" @checked(old('sync_price_stock', $account->sync_price_stock))>
                Fiyat/stok senkronu
            </label>
        @endif
        @if ($account->marketplace->supportsOrderApi())
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="sync_orders" value="0">
                <input type="checkbox" name="sync_orders" value="1" @checked(old('sync_orders', $account->sync_orders))>
                Sipariş çek
            </label>
        @endif

        <fieldset class="space-y-3 border-t border-ink-100 pt-4">
            <legend class="text-sm font-medium text-ink-900">Kimlik bilgileri</legend>
            <p class="text-xs text-ink-500">Ham değerler HTML’e yazılmaz. Boş bırakılan alan mevcut sırrı korur.</p>
            @foreach ($account->marketplace->credentialKeys() as $key)
                <div>
                    <label class="kg-label">{{ $account->marketplace->credentialLabel($key) }}</label>
                    @if ($account->maskedCredential($key))
                        <p class="mb-1 font-mono text-xs text-ink-500">Kayıtlı: {{ $account->maskedCredential($key) }}</p>
                    @endif
                    <input type="password" name="credentials[{{ $key }}]" value="" autocomplete="new-password" class="kg-field" placeholder="Değiştirmek için yazın">
                </div>
            @endforeach
        </fieldset>

        <div class="flex gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.marketplace.index') }}" class="kg-btn-secondary">Vazgeç</a>
        </div>
    </form>

    @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
        <form method="POST" action="{{ route('admin.marketplace.test', $account) }}" class="mt-4">
            @csrf
            <button class="kg-btn-secondary">Bağlantıyı test et</button>
        </form>
    @endcan
@endsection
