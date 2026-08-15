@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-md py-16">
        <h1 class="text-3xl font-medium text-gray-950">Üye ol</h1>
        <form method="POST" action="{{ route('account.register.store') }}" class="mt-8 space-y-4">
            @csrf
            @if ($errors->any())
                <p class="rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm">Ad</label>
                    <input name="first_name" value="{{ old('first_name') }}" class="sf-field" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm">Soyad</label>
                    <input name="last_name" value="{{ old('last_name') }}" class="sf-field" required>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm">E-posta</label>
                <input type="email" name="email" value="{{ old('email') }}" class="sf-field" required>
            </div>
            <div>
                <label class="mb-1 block text-sm">Telefon</label>
                <input name="phone" value="{{ old('phone') }}" class="sf-field">
            </div>
            <div>
                <label class="mb-1 block text-sm">Parola</label>
                <input type="password" name="password" class="sf-field" required>
            </div>
            <div>
                <label class="mb-1 block text-sm">Parola tekrar</label>
                <input type="password" name="password_confirmation" class="sf-field" required>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="accept_terms" value="1" required>
                Üyelik sözleşmesini kabul ediyorum
            </label>
            <button type="submit" class="sf-btn-primary w-full">Hesap oluştur</button>
        </form>
        <p class="mt-6 text-sm text-gray-600">Zaten üye misiniz? <a href="{{ route('account.login') }}" class="underline">Giriş yapın</a></p>
    </div>
@endsection
