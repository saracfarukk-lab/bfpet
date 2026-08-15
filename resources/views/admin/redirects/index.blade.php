@extends('admin.layouts.app')

@section('title', 'Yönlendirmeler')

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Kaynak veya hedef ara" class="kg-field max-w-xs">
            <select name="active" class="kg-field max-w-40">
                <option value="">Tümü</option>
                <option value="1" @selected(request('active') === '1')>Aktif</option>
                <option value="0" @selected(request('active') === '0')>Kapalı</option>
            </select>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
        </form>
        <form method="POST" action="{{ route('admin.redirects.sync') }}">
            @csrf
            <button type="submit" class="kg-btn-secondary">Yerleşik kuralları senkronla</button>
        </form>
        <a href="{{ route('admin.redirects.create') }}" class="kg-btn-primary">Yeni yönlendirme</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
                <thead>
                    <tr>
                        <th>Kaynak</th>
                        <th>Hedef</th>
                        <th>Kod</th>
                        <th>Kaynak türü</th>
                        <th>Hit</th>
                        <th class="text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($redirects as $redirect)
                        <tr>
                            <td class="font-mono text-xs text-ink-800">{{ $redirect->source_path }}</td>
                            <td class="font-mono text-xs text-ink-500">{{ $redirect->target_path ?: '—' }}</td>
                            <td>{{ $redirect->status_code }}</td>
                            <td class="text-xs text-ink-500">{{ $redirect->source }}</td>
                            <td class="text-ink-500">{{ $redirect->hits }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.redirects.edit', $redirect) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                                    <form method="POST" action="{{ route('admin.redirects.destroy', $redirect) }}"
                                          data-confirm="Bu yönlendirme silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-500">Yönlendirme yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $redirects->links() }}</div>
@endsection
