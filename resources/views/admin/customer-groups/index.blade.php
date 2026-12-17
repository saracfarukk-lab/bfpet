@extends('admin.layouts.app')

@section('title', 'Müşteri grupları')

@section('content')
    <x-admin.page-intro title="Müşteri grupları">
        VIP, B2B ve bayi segmentleri. Gruba iskonto oranı ve ürün bazında özel fiyat tanımlayabilirsiniz; gruptaki müşteriler giriş yaptığında en düşük geçerli fiyatı görür.
    </x-admin.page-intro>

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.customers.index') }}" class="kg-btn-secondary">Müşteri listesi</a>
        </div>
    </div>

    @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
        <form method="POST" action="{{ route('admin.customer-groups.store') }}" class="kg-card mb-5 grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-7">
            @csrf
            <div class="lg:col-span-2">
                <label class="kg-label" for="name">Grup adı</label>
                <input id="name" name="name" type="text" required maxlength="120" class="kg-field" placeholder="Örn. VIP">
            </div>
            <div>
                <label class="kg-label" for="slug">Slug</label>
                <input id="slug" name="slug" type="text" maxlength="120" class="kg-field" placeholder="otomatik">
            </div>
            <div>
                <label class="kg-label" for="badge_color">Rozet</label>
                <select id="badge_color" name="badge_color" class="kg-field">
                    @foreach ($colors as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label" for="discount_rate">İskonto %</label>
                <input id="discount_rate" name="discount_rate" type="number" min="0" max="100" step="0.01" value="0" class="kg-field">
            </div>
            <div>
                <label class="kg-label" for="position">Sıra</label>
                <input id="position" name="position" type="number" min="0" value="0" class="kg-field">
            </div>
            <div class="flex items-end">
                <button type="submit" class="kg-btn-primary w-full">Ekle</button>
            </div>
            <div class="sm:col-span-2 lg:col-span-7">
                <label class="kg-label" for="description">Açıklama</label>
                <input id="description" name="description" type="text" maxlength="500" class="kg-field" placeholder="İsteğe bağlı">
            </div>
            <input type="hidden" name="is_active" value="1">
        </form>
    @endcan

    <x-admin.list-card title="Gruplar" :meta="$groups->count().' grup'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Grup</th>
                    <th>Slug</th>
                    <th>Müşteri</th>
                    <th>İskonto</th>
                    <th>Özel fiyat</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($groups as $group)
                    <tr>
                        <td>
                            <span class="kg-badge {{ $group->badgeClasses() }}">{{ $group->name }}</span>
                            @if ($group->description)
                                <p class="mt-1 text-xs text-ink-500">{{ $group->description }}</p>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-ink-500">{{ $group->slug }}</td>
                        <td class="tabular-nums">
                            <a href="{{ route('admin.customers.index', ['group' => $group->id]) }}" class="text-brand-600 hover:underline">{{ $group->customers_count }}</a>
                        </td>
                        <td class="tabular-nums">
                            {{ (float) $group->discount_rate > 0 ? '%'.rtrim(rtrim(number_format((float) $group->discount_rate, 2, ',', ''), '0'), ',') : '—' }}
                        </td>
                        <td class="tabular-nums">
                            <a href="{{ route('admin.customer-groups.prices.index', $group) }}" class="text-brand-600 hover:underline">{{ $group->prices_count }} ürün</a>
                        </td>
                        <td>
                            <span class="kg-badge {{ $group->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                                {{ $group->is_active ? 'Aktif' : 'Kapalı' }}
                            </span>
                        </td>
                        <td class="text-right">
                            @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
                                <details class="relative inline-block text-left">
                                    <summary class="cursor-pointer text-sm font-medium text-brand-600 hover:underline">Düzenle</summary>
                                    <form method="POST" action="{{ route('admin.customer-groups.update', $group) }}"
                                          class="absolute right-0 z-10 mt-2 w-72 space-y-3 rounded-xl border border-ink-200 bg-white p-4 shadow-sm">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="kg-label text-xs">Ad</label>
                                            <input name="name" type="text" required value="{{ $group->name }}" class="kg-field">
                                        </div>
                                        <div>
                                            <label class="kg-label text-xs">Slug</label>
                                            <input name="slug" type="text" value="{{ $group->slug }}" class="kg-field font-mono">
                                        </div>
                                        <div>
                                            <label class="kg-label text-xs">Açıklama</label>
                                            <input name="description" type="text" value="{{ $group->description }}" class="kg-field">
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="kg-label text-xs">Rozet</label>
                                                <select name="badge_color" class="kg-field">
                                                    @foreach ($colors as $value => $label)
                                                        <option value="{{ $value }}" @selected($group->badge_color === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="kg-label text-xs">Sıra</label>
                                                <input name="position" type="number" min="0" value="{{ $group->position }}" class="kg-field">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="kg-label text-xs">İskonto % (liste fiyatından)</label>
                                            <input name="discount_rate" type="number" min="0" max="100" step="0.01" value="{{ (float) $group->discount_rate }}" class="kg-field">
                                        </div>
                                        <label class="flex items-center gap-2 text-sm text-ink-700">
                                            <input type="hidden" name="is_active" value="0">
                                            <input type="checkbox" name="is_active" value="1" @checked($group->is_active) class="h-4 w-4 rounded border-ink-300 text-brand-600">
                                            Aktif
                                        </label>
                                        <button type="submit" class="kg-btn-primary w-full">Kaydet</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.customer-groups.destroy', $group) }}" class="inline" data-confirm="Grup silinecek; müşteri atamaları kalkar.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="ml-3 text-sm text-red-600 hover:underline">Sil</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="7" title="Grup yok" description="İlk müşteri grubunu ekleyin." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
@endsection
