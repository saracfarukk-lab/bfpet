@extends('admin.layouts.app')

@section('title', 'N Kolay ayarları')

@section('content')
    <form method="POST" action="{{ route('admin.integrations.payment.nkolay.update') }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <p class="text-sm text-ink-500">Callback: <code>{{ $callbackUrl }}</code></p>
        <p class="text-sm text-ink-500">
            N Kolay panelindeki <strong>Token (sx)</strong> ve <strong>Merchant Secret Key</strong> yeterlidir.
            İptal/İade ve İşlem Listeleme değerleri ödeme için gerekmez.
        </p>
        <div>
            <label class="kg-label">Token (sx) {{ $values['has_sx'] ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="sx" class="kg-field" autocomplete="off" placeholder="{{ $values['has_sx'] ? 'Değiştirmek için yeni token yazın' : 'Tokeni Göster → kopyala' }}">
        </div>
        <div>
            <label class="kg-label">Merchant Secret Key {{ $values['has_secret'] ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="secret" class="kg-field" autocomplete="new-password" placeholder="{{ $values['has_secret'] ? 'Değiştirmek için yeni secret yazın' : 'Secret Key’i Göster → kopyala' }}">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="test_mode" value="1" @checked(old('test_mode', $values['test_mode']))>
            Test modu (paynkolaytest.nkolayislem.com.tr)
        </label>
        <div class="flex gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.integrations.payment.index') }}" class="kg-btn-secondary">Geri</a>
        </div>
    </form>
@endsection
