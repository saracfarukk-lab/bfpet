@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-lg py-10">
        <h1 class="text-3xl font-medium text-gray-950">Hesap bilgileri</h1>
        @include('site.account._nav')
        <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm">Ad</label>
                    <input name="first_name" value="{{ old('first_name', $customer->first_name) }}" class="sf-field" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm">Soyad</label>
                    <input name="last_name" value="{{ old('last_name', $customer->last_name) }}" class="sf-field" required>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm">E-posta</label>
                <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="sf-field" required>
            </div>
            <div>
                <label class="mb-1 block text-sm">Telefon</label>
                <input name="phone" value="{{ old('phone', $customer->phone) }}" class="sf-field">
            </div>
            <div>
                <label class="mb-1 block text-sm">Yeni parola</label>
                <input type="password" name="password" class="sf-field" autocomplete="new-password">
            </div>
            <div>
                <label class="mb-1 block text-sm">Yeni parola tekrar</label>
                <input type="password" name="password_confirmation" class="sf-field" autocomplete="new-password">
            </div>
            @if ($errors->any())
                <p class="text-sm text-red-600">{{ $errors->first() }}</p>
            @endif
            <button type="submit" class="sf-btn-primary">Kaydet</button>
        </form>
    </div>
@endsection
