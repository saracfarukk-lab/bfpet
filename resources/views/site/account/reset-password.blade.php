@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-md py-16">
        <h1 class="text-3xl font-medium text-gray-950">Yeni parola</h1>
        <form method="POST" action="{{ route('account.password.update') }}" class="mt-8 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="mb-1 block text-sm">E-posta</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" class="sf-field" required>
            </div>
            <div>
                <label class="mb-1 block text-sm">Yeni parola</label>
                <input type="password" name="password" class="sf-field" required autocomplete="new-password">
            </div>
            <div>
                <label class="mb-1 block text-sm">Yeni parola tekrar</label>
                <input type="password" name="password_confirmation" class="sf-field" required autocomplete="new-password">
            </div>
            @if ($errors->any())
                <p class="text-sm text-sale">{{ $errors->first() }}</p>
            @endif
            <button type="submit" class="sf-btn-primary w-full">Parolayı güncelle</button>
        </form>
    </div>
@endsection
