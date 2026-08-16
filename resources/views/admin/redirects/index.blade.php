@extends('admin.layouts.app')

@section('title', 'Yönlendirmeler')

@section('content')
    <x-admin.page-intro title="Yönlendirmeler" :meta="'301/302 kuralları · '.number_format($redirects->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.redirects.index', request()->except('active', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('active')])>
            Tümü
        </a>
        <a href="{{ route('admin.redirects.index', array_merge(request()->except('page'), ['active' => '1'])) }}"
           @class(['admin-status-chip', 'is-active' => request('active') === '1'])>
            Aktif
        </a>
        <a href="{{ route('admin.redirects.index', array_merge(request()->except('page'), ['active' => '0'])) }}"
           @class(['admin-status-chip', 'is-active' => request('active') === '0'])>
            Kapalı
        </a>
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request()->filled('active'))
                <input type="hidden" name="active" value="{{ request('active') }}">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Kaynak veya hedef ara" class="kg-field">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('active'))
                <a href="{{ route('admin.redirects.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <form method="POST" action="{{ route('admin.redirects.sync') }}">
                @csrf
                <button type="submit" class="kg-btn-secondary">Yerleşik kuralları senkronla</button>
            </form>
            <a href="{{ route('admin.redirects.create') }}" class="kg-btn-primary">Yeni yönlendirme</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$redirects->firstItem() ? $redirects->firstItem().'–'.$redirects->lastItem().' / '.number_format($redirects->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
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
                        <td class="tabular-nums text-ink-500">{{ $redirect->hits }}</td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.redirects.edit', $redirect) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.redirects.destroy', $redirect) }}" class="inline"
                                      data-confirm="Bu yönlendirme silinecek. Onaylıyor musunuz?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Yönlendirme yok" description="İlk kuralı ekleyin veya yerleşik kuralları senkronlayın.">
                        <a href="{{ route('admin.redirects.create') }}" class="kg-btn-primary">Yeni yönlendirme</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $redirects->links() }}</div>
@endsection
