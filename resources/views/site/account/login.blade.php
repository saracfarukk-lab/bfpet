@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-md py-16">
        <h1 class="text-3xl font-medium text-gray-950">Giriş yap</h1>
        <form method="POST" action="{{ route('account.login.store') }}" class="mt-8 space-y-4">
            @csrf
            @if ($errors->any())
                <p class="rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif
            <div>
                <label for="email" class="mb-1 block text-sm">E-posta</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="sf-field" required autofocus>
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm">Parola</label>
                <input id="password" type="password" name="password" class="sf-field" required>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1"> Beni hatırla
            </label>
            <button type="submit" class="sf-btn-primary w-full">Giriş yap</button>
        </form>
        <p class="mt-6 text-sm text-gray-600">
            <a href="{{ route('account.password.request') }}" class="underline">Parolamı unuttum</a>
        </p>
        <p class="mt-3 text-sm text-gray-600">Hesabınız yok mu? <a href="{{ route('account.register') }}" class="underline">Üye olun</a></p>
    </div>
@endsection
