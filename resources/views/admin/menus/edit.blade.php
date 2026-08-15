@extends('admin.layouts.app')

@section('title', $menu->name)

@section('content')
    @php
        $items = $menu->items;
        $indexById = $items->pluck('id')->flip();
    @endphp

    <form method="POST" action="{{ route('admin.menus.update', $menu) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="kg-card max-w-xl space-y-3 p-5">
            <label class="kg-label" for="name">Menü adı</label>
            <input id="name" name="name" type="text" required value="{{ old('name', $menu->name) }}" class="kg-field">
            <p class="text-xs text-ink-500">Konum: <span class="font-mono">{{ $menu->location }}</span></p>
        </div>

        <div data-repeater data-next-index="{{ $items->count() }}" class="kg-card space-y-4 p-5">
            <h2 class="text-sm font-semibold text-ink-900">Öğeler</h2>
            <p class="text-xs text-ink-500">
                Üst öğe numarası, listedeki sıra numarasıdır (0’dan başlar). Bağlı içerik seçilirse slug değişse bile menü adresi güncel kalır.
            </p>

            <div data-repeater-list class="space-y-3">
                @foreach ($items as $index => $item)
                    @include('admin.menus._item-row', [
                        'index' => $index,
                        'item' => $item,
                        'parentIndex' => $item->parent_id ? ($indexById[$item->parent_id] ?? '') : '',
                        'linkTargets' => $linkTargets,
                    ])
                @endforeach
            </div>

            <button type="button" data-repeater-add class="kg-btn-secondary px-3 py-1.5 text-xs">Öğe ekle</button>
            <template>
                @include('admin.menus._item-row', [
                    'index' => '__INDEX__',
                    'item' => null,
                    'parentIndex' => '',
                    'linkTargets' => $linkTargets,
                ])
            </template>
        </div>

        <button type="submit" class="kg-btn-primary">Kaydet</button>
        <a href="{{ route('admin.menus.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </form>
@endsection
