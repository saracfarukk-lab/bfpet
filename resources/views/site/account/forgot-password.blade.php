@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-md py-16">
        <h1 class="text-3xl font-medium text-gray-950">Parola sıfırlama</h1>
        <p class="mt-2 text-sm text-gray-600">Kayıtlı e-posta adresinize parola sıfırlama bağlantısı iletilir.</p>
        <form method="POST" action="{{ route('account.password.email') }}" class="mt-8 space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-sm">E-posta</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="sf-field" required autofocus>
                @error('email')<p class="mt-1 text-sm text-sale">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="sf-btn-primary w-full">Bağlantı iste</button>
        </form>
        <p class="mt-6 text-sm text-gray-600"><a href="{{ route('account.login') }}" class="underline">Girişe dön</a></p>
    </div>
@endsection
