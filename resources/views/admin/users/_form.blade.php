@php
    $editing = isset($user);
    $selectedRoles = old('roles', $editing ? $user->roles->pluck('id')->all() : []);
@endphp

<form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}"
      class="kg-card max-w-2xl space-y-5 p-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div>
        <label for="name" class="kg-label">Ad soyad</label>
        <input id="name" name="name" type="text" required maxlength="120"
               value="{{ old('name', $editing ? $user->name : '') }}" class="kg-field">
        @error('name') <p class="kg-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="kg-label">E-posta</label>
        <input id="email" name="email" type="email" required maxlength="190"
               value="{{ old('email', $editing ? $user->email : '') }}" class="kg-field">
        @error('email') <p class="kg-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="password" class="kg-label">
                Parola {{ $editing ? '(değiştirmek istemiyorsanız boş bırakın)' : '' }}
            </label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   {{ $editing ? '' : 'required' }} class="kg-field">
            <p class="mt-1 text-xs text-ink-500">En az 12 karakter, harf ve rakam içermeli.</p>
            @error('password') <p class="kg-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="kg-label">Parola tekrar</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" {{ $editing ? '' : 'required' }} class="kg-field">
        </div>
    </div>

    <fieldset>
        <legend class="kg-label">Roller</legend>
        <div class="space-y-2 rounded-lg border border-ink-200 p-4">
            @foreach ($roles as $role)
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="roles[]" value="{{ $role->id }}"
                           @checked(in_array($role->id, $selectedRoles))
                           class="mt-0.5 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block text-sm font-medium text-ink-800">{{ $role->label }}</span>
                        <span class="block text-xs text-ink-500">{{ $role->description }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('roles') <p class="kg-error">{{ $message }}</p> @enderror
    </fieldset>

    @php $isSelf = $editing && $user->is(auth()->user()); @endphp

    <label class="flex items-center gap-2 text-sm text-ink-700">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1"
               @checked(old('is_active', $editing ? $user->is_active : true))
               @disabled($isSelf)
               class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
        Hesap aktif
        @if ($isSelf)
            <span class="text-xs text-ink-500">(kendi hesabınızı pasife alamazsınız)</span>
        @endif
    </label>

    <div class="flex items-center gap-3 border-t border-ink-100 pt-5">
        <button type="submit" class="kg-btn-primary">{{ $editing ? 'Güncelle' : 'Oluştur' }}</button>
        <a href="{{ route('admin.users.index') }}" class="kg-btn-secondary">Vazgeç</a>
    </div>
</form>
