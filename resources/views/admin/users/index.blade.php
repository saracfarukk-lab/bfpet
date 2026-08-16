@extends('admin.layouts.app')

@section('title', 'Kullanıcılar')

@section('content')
    <x-admin.page-intro title="Kullanıcılar" :meta="'Panel hesapları · '.number_format($users->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Ad veya e-posta ara" class="kg-field">
            </div>
            <button type="submit" class="kg-btn-secondary">Ara</button>
            @if (request()->filled('q'))
                <a href="{{ route('admin.users.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.users.create') }}" class="kg-btn-primary">Yeni kullanıcı</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$users->firstItem() ? $users->firstItem().'–'.$users->lastItem().' / '.number_format($users->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Ad soyad</th>
                    <th>E-posta</th>
                    <th>Roller</th>
                    <th>Durum</th>
                    <th>Son giriş</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $user->name }}</td>
                        <td class="text-ink-600">{{ $user->email }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($user->roles as $role)
                                    <span class="kg-badge bg-ink-100 text-ink-700">{{ $role->label }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            @if ($user->is_active)
                                <span class="kg-badge bg-emerald-100 text-emerald-800">aktif</span>
                            @else
                                <span class="kg-badge bg-ink-100 text-ink-600">pasif</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-ink-500">
                            {{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}
                        </td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.users.edit', $user) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                          data-confirm="{{ $user->name }} silinecek. Onaylıyor musunuz?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Kullanıcı bulunamadı" description="Yeni panel kullanıcısı ekleyin.">
                        <a href="{{ route('admin.users.create') }}" class="kg-btn-primary">Yeni kullanıcı</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
