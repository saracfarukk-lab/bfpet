@extends('admin.layouts.app')
@section('title', $item->exists ? 'Referans düzenle' : 'Yeni referans')
@section('content')
<form method="POST" action="{{ $item->exists ? route('admin.project-references.update', $item) : route('admin.project-references.store') }}" class="kg-card max-w-3xl space-y-4 p-6">
@csrf
@if ($item->exists) @method('PUT') @endif
<div><label class="kg-label">Başlık</label><input name="title" class="kg-field" value="{{ old('title', $item->title) }}" required></div>
<div><label class="kg-label">Slug</label><input name="slug" class="kg-field" value="{{ old('slug', $item->slug) }}"></div>
<div class="grid gap-4 sm:grid-cols-2">
<div><label class="kg-label">Müşteri</label><input name="client" class="kg-field" value="{{ old('client', $item->client) }}"></div>
<div><label class="kg-label">Lokasyon</label><input name="location" class="kg-field" value="{{ old('location', $item->location) }}"></div>
</div>
<div><label class="kg-label">Özet</label><textarea name="summary" rows="2" class="kg-field">{{ old('summary', $item->summary) }}</textarea></div>
<div><label class="kg-label">İçerik</label><textarea name="body" rows="8" class="kg-field">{{ old('body', $item->body) }}</textarea></div>
<div><label class="kg-label">Kapak URL</label><input name="cover_url" class="kg-field" value="{{ old('cover_url', $item->cover_url) }}"></div>
<div><label class="kg-label">Sıra</label><input type="number" name="position" class="kg-field" value="{{ old('position', $item->position ?? 0) }}"></div>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $item->is_published))> Yayında</label>
<button class="kg-btn-primary">Kaydet</button>
</form>
@endsection
