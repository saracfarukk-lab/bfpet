@extends('admin.layouts.app')

@section('title', 'PayTR ayarları')

@section('content')
    <form method="POST" action="{{ route('admin.integrations.payment.paytr.update') }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <p class="text-sm text-ink-500">Callback: <code>{{ $callbackUrl }}</code></p>
        <div>
            <label class="kg-label">Merchant ID</label>
            <input name="merchant_id" value="{{ old('merchant_id', $values['merchant_id']) }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label">Merchant Key {{ $values['has_key'] ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="merchant_key" class="kg-field" autocomplete="new-password" placeholder="Değiştirmek için yazın">
        </div>
        <div>
            <label class="kg-label">Merchant Salt {{ $values['has_salt'] ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="merchant_salt" class="kg-field" autocomplete="new-password" placeholder="Değiştirmek için yazın">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="test_mode" value="1" @checked(old('test_mode', $values['test_mode']))>
            Test modu
        </label>
        <div class="flex gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.integrations.payment.index') }}" class="kg-btn-secondary">Geri</a>
        </div>
    </form>
@endsection
