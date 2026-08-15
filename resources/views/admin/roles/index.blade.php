@extends('admin.layouts.app')

@section('title', 'Roller ve Yetkiler')

@section('content')
    <div class="mb-5 flex justify-end">
        <a href="{{ route('admin.roles.create') }}" class="kg-btn-primary">Yeni rol</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                    @foreach ($roles as $role)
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
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.roles.edit', $role) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>

                                    @unless ($role->is_system)
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                              data-confirm="{{ $role->label }} silinecek. Onaylıyor musunuz?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
