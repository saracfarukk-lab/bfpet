    <form method="POST" action="{{ $redirect->exists ? route('admin.redirects.update', $redirect) : route('admin.redirects.store') }}"
          class="kg-card max-w-2xl space-y-4 p-6">
        @csrf
        @if ($redirect->exists)
            @method('PUT')
        @endif

        <div>
            <label for="source_path" class="kg-label">Kaynak adres</label>
            <input id="source_path" name="source_path" value="{{ old('source_path', $redirect->source_path) }}" class="kg-field font-mono text-sm" required>
            @error('source_path')<p class="kg-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="target_path" class="kg-label">Hedef adres</label>
            <input id="target_path" name="target_path" value="{{ old('target_path', $redirect->target_path) }}" class="kg-field font-mono text-sm">
            <p class="mt-1 text-xs text-ink-500">410 için boş bırakın.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="status_code" class="kg-label">Durum kodu</label>
                <select id="status_code" name="status_code" class="kg-field">
                    @foreach ([301, 302, 307, 308, 410] as $code)
                        <option value="{{ $code }}" @selected((int) old('status_code', $redirect->status_code ?: 301) === $code)>{{ $code }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="position" class="kg-label">Sıra</label>
                <input id="position" name="position" type="number" min="0" value="{{ old('position', $redirect->position ?? 0) }}" class="kg-field">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_regex" value="0">
            <input type="checkbox" name="is_regex" value="1" @checked(old('is_regex', $redirect->is_regex))>
            Regex kuralı
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $redirect->is_active ?? true))>
            Aktif
        </label>
        <div>
            <label for="notes" class="kg-label">Not</label>
            <textarea id="notes" name="notes" rows="2" class="kg-field">{{ old('notes', $redirect->notes) }}</textarea>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.redirects.index') }}" class="kg-btn-secondary">Vazgeç</a>
        </div>
    </form>
