@extends('admin.layouts.app')

@section('title', 'Sayfalar')

@section('content')
    <x-admin.page-intro title="Sayfalar" :meta="'İçerik sayfaları · '.number_format($pages->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.pages.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.pages.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
               @class(['admin-status-chip', 'is-active' => request('status') === $status->value])>
                {{ $status->label() }}
            </a>
        @endforeach
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Başlık ara" class="kg-field">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.pages.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.pages.create') }}" class="kg-btn-primary">Yeni sayfa</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$pages->firstItem() ? $pages->firstItem().'–'.$pages->lastItem().' / '.number_format($pages->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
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
                        <td class="max-w-[16rem] truncate font-mono text-xs text-ink-500">{{ $page->url() }}</td>
                        <td><span class="kg-badge {{ $page->status->badgeClasses() }}">{{ $page->status->label() }}</span></td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.pages.edit', $page) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" class="inline"
                                      data-confirm="{{ $page->title }} arşivlenecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Arşivle</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="4" title="Sayfa bulunamadı" description="İlk sayfayı oluşturun.">
                        <a href="{{ route('admin.pages.create') }}" class="kg-btn-primary">Yeni sayfa</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $pages->links() }}</div>
@endsection
