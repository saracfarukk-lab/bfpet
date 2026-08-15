@extends('admin.layouts.app')

@section('title', 'Kargo entegrasyonu')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-ink-900">Kargo entegrasyonu</h1>
        <p class="mt-1 text-sm text-ink-500">
            Ücret kuralları + taşıyıcı (manuel / DHL). DHL varsayılanı dry-run / sandbox’tır.
        </p>
    </div>

    @if (session('error'))
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <div class="mb-6 flex flex-wrap gap-2">
        @foreach ($providers as $provider)
            <span class="kg-badge {{ $provider['configured'] ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-700' }}">
                {{ $provider['label'] }} · {{ $provider['configured'] ? 'hazır' : 'kapalı' }}
            </span>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.integrations.shipping.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="kg-card max-w-3xl space-y-4 p-6">
            <h2 class="text-sm font-semibold text-ink-900">Ücretler</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="kg-label">Sabit kargo ücreti (TL)</label>
                    <input type="number" step="0.01" min="0" name="flat_rate_amount" value="{{ old('flat_rate_amount', $flatRate) }}" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">Kargo etiketi</label>
                    <input name="flat_rate_label" value="{{ old('flat_rate_label', $flatLabel) }}" class="kg-field">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="free_shipping_enabled" value="1" @checked(old('free_shipping_enabled', $freeEnabled))>
                Ücretsiz kargo aktif
            </label>
            <div>
                <label class="kg-label">Ücretsiz kargo alt limiti</label>
                <input type="number" step="0.01" min="0" name="free_shipping_min_total" value="{{ old('free_shipping_min_total', $freeMin) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Varsayılan taşıyıcı</label>
                <select name="default_carrier" class="kg-field">
                    <option value="manual" @selected(old('default_carrier', $dhl['default_carrier']) === 'manual')>Manuel</option>
                    <option value="dhl" @selected(old('default_carrier', $dhl['default_carrier']) === 'dhl')>DHL eCommerce</option>
                </select>
            </div>
        </div>

        <div class="kg-card max-w-3xl space-y-4 p-6">
            <h2 class="text-sm font-semibold text-ink-900">DHL eCommerce</h2>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="dhl_enabled" value="1" @checked(old('dhl_enabled', $dhl['dhl_enabled']))>
                DHL aktif
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="dhl_sandbox" value="1" @checked(old('dhl_sandbox', $dhl['dhl_sandbox']))>
                Sandbox / dry-run (API yoksa offline etiket üretir)
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="kg-label">API base URL</label>
                    <input name="dhl_base_url" value="{{ old('dhl_base_url', $dhl['dhl_base_url']) }}" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">Client ID</label>
                    <input name="dhl_client_id" value="{{ old('dhl_client_id', $dhl['dhl_client_id']) }}" class="kg-field" autocomplete="off">
                </div>
                <div>
                    <label class="kg-label">Client secret {{ $dhl['has_secret'] ? '(kayıtlı)' : '' }}</label>
                    <input type="password" name="dhl_client_secret" value="" class="kg-field" autocomplete="new-password" placeholder="{{ $dhl['has_secret'] ? 'Değiştirmek için yazın' : '' }}">
                </div>
                <div>
                    <label class="kg-label">Customer number</label>
                    <input name="dhl_customer_number" value="{{ old('dhl_customer_number', $dhl['dhl_customer_number']) }}" class="kg-field">
                </div>
                <div>
                    <label class="kg-label">Account number</label>
                    <input name="dhl_account_number" value="{{ old('dhl_account_number', $dhl['dhl_account_number']) }}" class="kg-field">
                </div>
            </div>
            <h3 class="pt-2 text-xs font-semibold uppercase tracking-wide text-ink-500">Gönderici</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="kg-label">Ad</label><input name="dhl_sender_name" value="{{ old('dhl_sender_name', $dhl['dhl_sender_name']) }}" class="kg-field"></div>
                <div><label class="kg-label">Telefon</label><input name="dhl_sender_phone" value="{{ old('dhl_sender_phone', $dhl['dhl_sender_phone']) }}" class="kg-field"></div>
                <div><label class="kg-label">E-posta</label><input name="dhl_sender_email" value="{{ old('dhl_sender_email', $dhl['dhl_sender_email']) }}" class="kg-field"></div>
                <div><label class="kg-label">Şehir</label><input name="dhl_sender_city" value="{{ old('dhl_sender_city', $dhl['dhl_sender_city']) }}" class="kg-field"></div>
                <div class="sm:col-span-2"><label class="kg-label">Adres</label><input name="dhl_sender_address" value="{{ old('dhl_sender_address', $dhl['dhl_sender_address']) }}" class="kg-field"></div>
                <div><label class="kg-label">Posta kodu</label><input name="dhl_sender_postal_code" value="{{ old('dhl_sender_postal_code', $dhl['dhl_sender_postal_code']) }}" class="kg-field"></div>
            </div>
            <p class="text-xs text-ink-500">Canlı API: <code>KOSAR_ALLOW_LIVE_WRITES</code> + <code>KOSAR_ALLOW_SHIPPING_LIVE</code>.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button class="kg-btn-primary">Kaydet</button>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.integrations.shipping.dhl.test') }}" class="mt-4">
        @csrf
        <button class="kg-btn-secondary">DHL bağlantısını test et</button>
    </form>
@endsection
