@extends('admin.layouts.app')

@section('title', 'Telegram bildirimleri')

@section('content')
    <form method="POST" action="{{ route('admin.integrations.telegram.update') }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled))>
            Telegram bildirimleri açık (config)
        </label>
        <div>
            <label class="kg-label">Bot token {{ $hasToken ? '(kayıtlı)' : '' }}</label>
            <input type="password" name="bot_token" class="kg-field" autocomplete="new-password" placeholder="Değiştirmek için yazın">
        </div>
        <div>
            <label class="kg-label">Chat ID</label>
            <input name="chat_id" value="{{ old('chat_id', $chatId) }}" class="kg-field">
        </div>
        <div class="flex flex-wrap gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <button form="telegram-test" class="kg-btn-secondary">Test gönder</button>
        </div>
    </form>
    <form id="telegram-test" method="POST" action="{{ route('admin.integrations.telegram.test') }}" class="hidden">@csrf</form>
@endsection
