@extends('admin.layouts.app')

@section('title', 'Roller ve Yetkiler')

@section('content')
    <x-admin.page-intro title="Roller ve yetkiler" :meta="$roles->count().' rol · yetki matrisi'" />

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.roles.create') }}" class="kg-btn-primary">Yeni rol</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$roles->count().' rol'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Rol</th>
                    <th>Makine adı</th>
                    <th>Yetki</th>
                    <th>Kullanıcı</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($roles as $role)
                    <tr>
                        <td>
                            <span class="font-medium text-ink-900">{{ $role->label }}</span>
                            @if ($role->is_system)
                                <span class="kg-badge ml-2 bg-ink-100 text-ink-600">sistem</span>
                            @endif
                            <span class="block text-xs text-ink-500">{{ $role->description }}</span>
                        </td>
                        <td><code class="rounded bg-ink-100 px-1.5 py-0.5 text-xs">{{ $role->name }}</code></td>
                        <td class="tabular-nums text-ink-600">
                            {{ $role->isSuperAdmin() ? 'tümü' : $role->permissions_count }}
                        </td>
                        <td class="tabular-nums text-ink-600">{{ $role->users_count }}</td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.roles.edit', $role) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                @unless ($role->is_system)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="inline"
                                          data-confirm="{{ $role->label }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Rol yok" description="İlk rolü oluşturun.">
                        <a href="{{ route('admin.roles.create') }}" class="kg-btn-primary">Yeni rol</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
@endsection
