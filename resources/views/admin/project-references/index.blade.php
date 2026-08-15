@extends('admin.layouts.app')
@section('title', 'Referans projeler')
@section('content')
<div class="mb-5"><a href="{{ route('admin.project-references.create') }}" class="kg-btn-primary">Yeni referans</a></div>
<div class="kg-card overflow-hidden">
<table class="kg-table">
<thead><tr><th>Başlık</th><th>Müşteri</th><th>Durum</th><th class="text-right">İşlem</th></tr></thead>
<tbody>
@forelse ($items as $item)
<tr>
<td class="font-medium">{{ $item->title }}</td>
<td>{{ $item->client ?: '—' }}</td>
<td><span class="kg-badge {{ $item->is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">{{ $item->is_published ? 'Yayında' : 'Taslak' }}</span></td>
<td class="text-right">
<a href="{{ route('admin.project-references.edit', $item) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
<form method="POST" action="{{ route('admin.project-references.destroy', $item) }}" class="inline" data-confirm="Silinsin mi?">@csrf @method('DELETE')<button class="text-sm text-red-600">Sil</button></form>
</td>
</tr>
@empty
<tr><td colspan="4" class="py-8 text-center text-ink-500">Referans yok.</td></tr>
@endforelse
</tbody>
</table>
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
