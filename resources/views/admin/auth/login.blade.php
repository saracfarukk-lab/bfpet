@extends('admin.layouts.guest')

@section('title', 'Panel Girişi')

@section('content')
    <div class="mb-8 text-center">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 text-lg font-semibold text-white">
            KG
        </div>
        <h1 class="text-xl font-semibold text-white">{{ config('app.name') }} Yönetim Paneli</h1>
        <p class="mt-1 text-sm text-ink-400">Devam etmek için giriş yapın.</p>
    </div>

    <form method="POST" action="{{ route('admin.login.store') }}" class="kg-card space-y-5 p-6">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div>
            <label for="email" class="kg-label">E-posta</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   autocomplete="username" class="kg-field">
        </div>

        <div>
            <label for="password" class="kg-label">Parola</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="kg-field">
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-600">
            <input type="checkbox" name="remember" value="1"
                   class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
            Beni hatırla
        </label>

        <button type="submit" class="kg-btn-primary w-full">Giriş yap</button>
    </form>

    <p class="mt-6 text-center text-xs text-ink-500">
        Panel hesapları yalnızca yönetici tarafından oluşturulur.
    </p>
@endsection
