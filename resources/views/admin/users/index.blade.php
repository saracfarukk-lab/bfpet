@extends('admin.layouts.app')

@section('title', 'Kullanıcılar')

@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-1 gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Ad veya e-posta ara"
                   class="kg-field max-w-xs">
            <button type="submit" class="kg-btn-secondary">Ara</button>
        </form>

        <a href="{{ route('admin.users.create') }}" class="kg-btn-primary">Yeni kullanıcı</a>
    </div>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}"
                                       class="text-sm text-brand-600 hover:underline">Düzenle</a>

                                    @unless ($user->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                              data-confirm="{{ $user->name }} silinecek. Onaylıyor musunuz?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:underline">Sil</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-ink-500">Kullanıcı bulunamadı.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
