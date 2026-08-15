@php
    $editing = isset($role);
    $checked = old('permissions', $selected);
    $isSuperAdmin = $editing && $role->isSuperAdmin();
@endphp

<form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
      class="space-y-5">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="kg-card max-w-2xl space-y-5 p-6">
        <div>
            <label for="label" class="kg-label">Rol adı</label>
            <input id="label" name="label" type="text" required maxlength="120"
                   value="{{ old('label', $editing ? $role->label : '') }}" class="kg-field">
            @error('label') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="name" class="kg-label">Makine adı</label>
            <input id="name" name="name" type="text" required maxlength="60" pattern="[a-z0-9\-]+"
                   value="{{ old('name', $editing ? $role->name : '') }}"
                   @readonly($editing && $role->is_system) class="kg-field">
            <p class="mt-1 text-xs text-ink-500">
                Küçük harf, rakam ve tire. {{ $editing && $role->is_system ? 'Sistem rollerinde değiştirilemez.' : '' }}
            </p>
            @error('name') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="kg-label">Açıklama</label>
            <textarea id="description" name="description" rows="2" maxlength="500"
                      class="kg-field">{{ old('description', $editing ? $role->description : '') }}</textarea>
            @error('description') <p class="kg-error">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($isSuperAdmin)
        <div class="kg-card max-w-2xl p-6">
            <p class="text-sm text-ink-600">
                Süper yönetici rolü yetki kontrolünden muaftır ve tüm modüllere erişir.
                Bu rolde yetki seçimi yapılmaz.
            </p>
        </div>
    @else
        <div class="kg-card overflow-hidden">
            <div class="border-b border-ink-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-ink-900">Yetkiler</h2>
                <p class="mt-0.5 text-sm text-ink-500">Bu role verilecek panel yetkilerini seçin.</p>
            </div>

            <div class="divide-y divide-ink-100">
                @foreach ($grouped as $group => $permissions)
                    <div class="p-5">
                        <label class="mb-3 flex items-center gap-2 text-sm font-semibold text-ink-800">
                            <input type="checkbox" data-toggle-group="{{ Str::slug($group) }}"
                                   class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                            {{ $group }}
                        </label>

                        <div data-permission-group="{{ Str::slug($group) }}"
                             class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($permissions as $permission)
                                <label class="flex items-start gap-2 rounded-lg border border-ink-200 px-3 py-2">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                           @checked(in_array($permission->id, $checked))
                                           class="mt-0.5 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                                    <span class="text-sm text-ink-700">{{ $permission->label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="flex items-center gap-3">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.roles.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
