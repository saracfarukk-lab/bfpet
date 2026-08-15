@extends('admin.layouts.app')

@section('title', 'Menüler')

@section('content')
    <form method="POST" action="{{ route('admin.menus.store') }}" class="kg-card mb-6 grid gap-4 p-5 sm:grid-cols-3">
        @csrf
        <div>
            <label class="kg-label">Menü adı</label>
            <input name="name" type="text" required maxlength="255" class="kg-field" placeholder="Ana menü">
        </div>
        <div>
            <label class="kg-label">Konum anahtarı</label>
            <input name="location" type="text" required maxlength="60" class="kg-field font-mono text-xs" placeholder="header">
            <p class="mt-1 text-xs text-ink-500">Tema bu anahtarla menüyü çeker: header, footer, mobile.</p>
        </div>
        <div class="flex items-end">
            <button type="submit" class="kg-btn-primary">Menü oluştur</button>
        </div>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Menü</th>
                    <th>Konum</th>
                    <th>Öğe</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $menu->name }}</td>
                        <td class="font-mono text-xs text-ink-500">{{ $menu->location }}</td>
                        <td>{{ $menu->items_count }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.menus.edit', $menu) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                            <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" class="inline"
                                  data-confirm="{{ $menu->name }} silinecek. Onaylıyor musunuz?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ml-3 text-sm text-red-600 hover:underline">Sil</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-ink-500">Henüz menü yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
