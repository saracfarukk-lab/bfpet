@extends('admin.layouts.app')

@php($isNew = ! $template->exists)

@section('title', $isNew ? 'Yeni şablon' : 'Şablon · '.$template->name)

@section('content')
    <form method="POST"
          action="{{ $isNew ? route('admin.email-templates.store') : route('admin.email-templates.update', $template) }}"
          class="kg-card max-w-3xl space-y-4 p-6">
        @csrf
        @unless ($isNew)
            @method('PUT')
        @endunless

        <p class="text-sm text-ink-500">Yer tutucular: <code>{{ '{{customer_name}}' }}</code>, <code>{{ '{{order_number}}' }}</code>, <code>{{ '{{total}}' }}</code>, <code>{{ '{{status}}' }}</code>, <code>{{ '{{campaign_title}}' }}</code></p>

        @if ($isNew)
            <div>
                <label class="kg-label">Anahtar</label>
                <input name="key" value="{{ old('key', $template->key) }}" class="kg-field font-mono text-sm" required placeholder="ornek_sablon">
                <p class="mt-1 text-xs text-ink-500">Sadece harf, rakam, tire ve alt çizgi.</p>
                @error('key')<p class="kg-error">{{ $message }}</p>@enderror
            </div>
        @else
            <p class="text-sm text-ink-500">Anahtar: <code class="font-mono">{{ $template->key }}</code></p>
        @endif

        <div>
            <label class="kg-label">Ad</label>
            <input name="name" value="{{ old('name', $template->name) }}" class="kg-field" required>
        </div>
        <div>
            <label class="kg-label">Konu</label>
            <input name="subject" value="{{ old('subject', $template->subject) }}" class="kg-field" required>
        </div>
        <div>
            <label class="kg-label">Ön başlık</label>
            <input name="preheader" value="{{ old('preheader', $template->preheader) }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label">Başlık</label>
            <input name="title" value="{{ old('title', $template->title) }}" class="kg-field">
        </div>
        <div>
            <label class="kg-label">Gövde</label>
            <textarea name="body" rows="10" class="kg-field" required>{{ old('body', $template->body) }}</textarea>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="kg-label">Buton metni</label>
                <input name="button_label" value="{{ old('button_label', $template->button_label) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Buton URL</label>
                <input name="button_url" value="{{ old('button_url', $template->button_url) }}" class="kg-field">
            </div>
        </div>
        <div>
            <label class="kg-label">Alt not</label>
            <input name="footer_note" value="{{ old('footer_note', $template->footer_note) }}" class="kg-field">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="active" value="1" @checked(old('active', $template->active))>
            Aktif
        </label>

        <div class="flex flex-wrap gap-3">
            <button class="kg-btn-primary">{{ $isNew ? 'Oluştur' : 'Kaydet' }}</button>
            @unless ($isNew)
                <a href="{{ route('admin.email-templates.preview', $template) }}" target="_blank" class="kg-btn-secondary">Önizle</a>
            @endunless
            <a href="{{ route('admin.email-templates.index') }}" class="kg-btn-secondary">Listeye dön</a>
        </div>
    </form>
@endsection
