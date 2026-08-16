@extends('admin.layouts.app')

@section('title', 'Blog taksonomisi')

@section('content')
    <x-admin.page-intro title="Blog taksonomisi" meta="Yazı kategorileri ve etiketleri" />

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-ink-900">Kategoriler</h2>

            <form method="POST" action="{{ route('admin.post-taxonomy.categories.store') }}" class="kg-card space-y-3 p-5">
                @csrf
                <input name="name" type="text" required maxlength="255" placeholder="Kategori adı" class="kg-field">
                <input name="slug" type="text" maxlength="255" placeholder="Slug (isteğe bağlı)" class="kg-field">
                <button type="submit" class="kg-btn-primary">Ekle</button>
            </form>

            <div class="kg-card overflow-hidden">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Ad</th>
                            <th>Yazı</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <form method="POST" action="{{ route('admin.post-taxonomy.categories.update', $category) }}" class="flex flex-wrap gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input name="name" type="text" required value="{{ $category->name }}" class="kg-field min-w-40">
                                        <input name="slug" type="text" required value="{{ $category->slug }}" class="kg-field min-w-32 font-mono text-xs">
                                        <button type="submit" class="kg-btn-secondary px-3 py-1.5 text-xs">Kaydet</button>
                                    </form>
                                </td>
                                <td class="text-ink-500">{{ $category->posts_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.post-taxonomy.categories.destroy', $category) }}"
                                          data-confirm="{{ $category->name }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-ink-500">Kategori yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="text-sm font-semibold text-ink-900">Etiketler</h2>

            <form method="POST" action="{{ route('admin.post-taxonomy.tags.store') }}" class="kg-card space-y-3 p-5">
                @csrf
                <input name="name" type="text" required maxlength="255" placeholder="Etiket adı" class="kg-field">
                <button type="submit" class="kg-btn-primary">Ekle</button>
            </form>

            <div class="kg-card overflow-hidden">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Ad</th>
                            <th>Yazı</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tags as $tag)
                            <tr>
                                <td>
                                    <p class="font-medium text-ink-900">{{ $tag->name }}</p>
                                    <p class="font-mono text-xs text-ink-500">{{ $tag->slug }}</p>
                                </td>
                                <td class="text-ink-500">{{ $tag->posts_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.post-taxonomy.tags.destroy', $tag) }}"
                                          data-confirm="{{ $tag->name }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-ink-500">Etiket yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
