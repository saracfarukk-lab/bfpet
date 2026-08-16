@extends('admin.layouts.app')

@section('title', 'Profilim')

@section('content')
    <x-admin.page-intro title="Profilim" meta="Hesap bilgileri ve şifre" />

    <form method="POST" action="{{ route('admin.profile.update') }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')

        <div>
            <label class="kg-label">Ad Soyad</label>
            <input name="name" value="{{ old('name', $user->name) }}" class="kg-field" required>
            @error('name')<p class="kg-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="kg-label">E-posta</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="kg-field" required>
            @error('email')<p class="kg-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="kg-label">Yeni parola</label>
            <input type="password" name="password" class="kg-field" autocomplete="new-password">
            @error('password')<p class="kg-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="kg-label">Yeni parola (tekrar)</label>
            <input type="password" name="password_confirmation" class="kg-field" autocomplete="new-password">
        </div>

        <button class="kg-btn-primary">Kaydet</button>
    </form>
@endsection
