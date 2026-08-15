@extends('admin.layouts.app')

@section('title', 'N Kolay ayarları')

@section('content')
    <form method="POST" action="{{ route('admin.integrations.payment.nkolay.update') }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <p class="text-sm text-ink-500">Callback: <code>{{ $callbackUrl }}</code></p>
        <div>
            <label class="kg-label">Client code</label>
            <input name="client_code" value="{{ old('client_code', $values['client_code']) }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label">Kullanıcı adı</label>
            <input name="client_username" value="{{ old('client_username', $values['client_username']) }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label">Parola {{ $values['has_password'] ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="client_password" class="kg-field" autocomplete="new-password">
        </div>
        <div>
            <label class="kg-label">Secret {{ $values['has_secret'] ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="secret" class="kg-field" autocomplete="new-password">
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
