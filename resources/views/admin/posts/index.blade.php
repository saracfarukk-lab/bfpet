@extends('admin.layouts.app')

@section('title', 'Blog')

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
            <select name="category" class="kg-field max-w-48">
                <option value="">Tüm kategoriler</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
        </form>
        <a href="{{ route('admin.posts.create') }}" class="kg-btn-primary">Yeni yazı</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                            <td class="font-mono text-xs text-ink-500">{{ $post->url() }}</td>
                            <td><span class="kg-badge {{ $post->status->badgeClasses() }}">{{ $post->status->label() }}</span></td>
                            <td class="whitespace-nowrap text-ink-500">{{ $post->published_at?->format('d.m.Y') ?? '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.posts.edit', $post) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.posts.destroy', $post) }}"
                                          data-confirm="{{ $post->title }} arşivlenecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Arşivle</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-ink-500">Yazı bulunamadı.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $posts->links() }}</div>
@endsection
