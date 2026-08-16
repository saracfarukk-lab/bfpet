@extends('admin.layouts.app')

@section('title', 'Menüler')

@section('content')
    <div class="admin-page-intro mb-5">
        <h2 class="text-lg font-semibold text-ink-900">Menü / footer hub</h2>
        <p class="mt-1 max-w-3xl text-sm text-ink-500">
            Vitrin sabit konum anahtarlarını kullanır: <code class="font-mono text-xs">header</code>,
            <code class="font-mono text-xs">footer</code>, <code class="font-mono text-xs">footer_legal</code>.
            Alt öğeler (parent) header’da çok seviyeli menü üretir; ayrı mega-menu görsel editörü yok — mevcut ağaç yeterlidir.
        </p>
    </div>

    <div class="admin-metric-grid mb-5">
        @foreach ($slots as $slot)
            @php
                $menu = $menus->firstWhere('location', $slot['location']);
            @endphp
            <a href="{{ $menu ? route('admin.menus.edit', $menu) : '#' }}"
               class="admin-metric-card {{ $menu ? '' : 'pointer-events-none opacity-60' }}">
                <span class="admin-metric-card__label">{{ $slot['name'] }}</span>
                <strong class="text-base font-mono">{{ $slot['location'] }}</strong>
                <small>{{ $menu ? ($menu->items_count.' öğe · '.$slot['hint']) : $slot['hint'] }}</small>
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.menus.store') }}" class="kg-card mb-6 grid gap-4 p-5 sm:grid-cols-3">
        @csrf
        <div>
            <label class="kg-label">Menü adı</label>
            <input name="name" type="text" required maxlength="255" class="kg-field" placeholder="Ana menü">
        </div>
        <div>
            <label class="kg-label">Konum anahtarı</label>
            <input name="location" type="text" required maxlength="60" list="menu-locations" class="kg-field font-mono text-xs" placeholder="header">
            <datalist id="menu-locations">
                @foreach ($slots as $slot)
                    <option value="{{ $slot['location'] }}">{{ $slot['name'] }}</option>
                @endforeach
            </datalist>
            <p class="mt-1 text-xs text-ink-500">Önerilen: header, footer, footer_legal.</p>
        </div>
        <div class="flex items-end">
            <button type="submit" class="kg-btn-primary">Menü oluştur</button>
        </div>
    </form>

    <div class="kg-card overflow-hidden">
        <div class="admin-table-wrap">
            <table class="kg-table kg-table-dense">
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
                        <td class="font-medium text-ink-900">
                            {{ $menu->name }}
                            @if ($menu->slotHint())
                                <p class="mt-0.5 text-xs font-normal text-ink-500">{{ $menu->slotHint() }}</p>
                            @endif
                        </td>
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
                    <tr><td colspan="4" class="admin-empty">Henüz menü yok.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endsection
