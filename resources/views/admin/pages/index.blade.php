@extends('admin.layouts.app')

@section('title', 'Sayfalar')

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Başlık ara" class="kg-field max-w-xs">
            <select name="status" class="kg-field max-w-40">
                <option value="">Tüm durumlar</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
        </form>
        <a href="{{ route('admin.pages.create') }}" class="kg-btn-primary">Yeni sayfa</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
                <thead>
                    <tr>
                        <th>Başlık</th>
                        <th>Adres</th>
                        <th>Durum</th>
                        <th class="text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pages as $page)
                        <tr>
                            <td class="font-medium text-ink-900">
                                {{ $page->title }}
                                @if ($page->parent)
                                    <span class="block text-xs font-normal text-ink-500">Üst: {{ $page->parent->title }}</span>
                                @endif
                            </td>
                            <td class="font-mono text-xs text-ink-500">{{ $page->url() }}</td>
                            <td><span class="kg-badge {{ $page->status->badgeClasses() }}">{{ $page->status->label() }}</span></td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}"
                                          data-confirm="{{ $page->title }} arşivlenecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Arşivle</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-ink-500">Sayfa bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $pages->links() }}</div>
@endsection
