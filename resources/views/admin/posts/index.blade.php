@extends('admin.layouts.app')

@section('title', 'Blog')

@section('content')
    <x-admin.page-intro title="Blog" :meta="'Yazılar · '.number_format($posts->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.posts.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.posts.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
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
            <div>
                <label class="kg-label text-xs">Kategori</label>
                <select name="category" class="kg-field max-w-48">
                    <option value="">Tümü</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status') || request()->filled('category'))
                <a href="{{ route('admin.posts.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.posts.create') }}" class="kg-btn-primary">Yeni yazı</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$posts->firstItem() ? $posts->firstItem().'–'.$posts->lastItem().' / '.number_format($posts->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Başlık</th>
                    <th>Adres</th>
                    <th>Durum</th>
                    <th>Yayın</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td>
                            <p class="font-medium text-ink-900">{{ $post->title }}</p>
                            <p class="text-xs text-ink-500">{{ $post->categories->pluck('name')->implode(', ') }}</p>
                        </td>
                        <td class="max-w-[14rem] truncate font-mono text-xs text-ink-500">{{ $post->url() }}</td>
                        <td><span class="kg-badge {{ $post->status->badgeClasses() }}">{{ $post->status->label() }}</span></td>
                        <td class="whitespace-nowrap text-ink-500">{{ $post->published_at?->format('d.m.Y') ?? '—' }}</td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.posts.edit', $post) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="inline"
                                      data-confirm="{{ $post->title }} arşivlenecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Arşivle</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Yazı bulunamadı" description="İlk blog yazısını oluşturun.">
                        <a href="{{ route('admin.posts.create') }}" class="kg-btn-primary">Yeni yazı</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
