@extends('admin.layouts.app')

@section('title', 'Tema Yönetimi')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-ink-900">Tema Yönetimi</h1>
        <p class="mt-1 text-sm text-ink-500">
            Yalnızca CSS değişkenleri (--color-brand, --radius-theme-*, --font-sans) güncellenir.
            Vitrin Blade sınıf isimleri korunur.
        </p>
        @if ($previewActive)
            <div class="mt-2 flex flex-wrap items-center gap-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                <span>Önizleme cookie’si aktif.</span>
                <form method="POST" action="{{ route('admin.theme.preview.clear') }}">
                    @csrf
                    <button class="font-semibold underline">Önizlemeyi kapat</button>
                </form>
            </div>
        @endif
    </div>

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <form method="POST" action="{{ route('admin.theme.update') }}" class="kg-card space-y-4 p-6" id="theme-form">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="kg-label" for="brand">Marka rengi</label>
                        <input id="brand" type="color" name="brand" value="{{ old('brand', $values['brand']) }}" class="kg-field h-12">
                    </div>
                    <div>
                        <label class="kg-label" for="accent">Vurgu</label>
                        <input id="accent" type="color" name="accent" value="{{ old('accent', $values['accent']) }}" class="kg-field h-12">
                    </div>
                    <div>
                        <label class="kg-label" for="radius">Köşe (px)</label>
                        <input id="radius" type="number" min="0" max="24" name="radius" value="{{ old('radius', $values['radius']) }}" class="kg-field">
                    </div>
                    <div>
                        <label class="kg-label" for="font">Yazı tipi</label>
                        <select id="font" name="font" class="kg-field">
                            @foreach ($fonts as $key => $font)
                                <option value="{{ $key }}" @selected(old('font', $values['font']) === $key)>{{ $font['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="kg-label" for="custom_css">Özel CSS</label>
                    <textarea id="custom_css" name="custom_css" rows="10" maxlength="{{ $customCssMax }}"
                              class="kg-field font-mono text-xs"
                              placeholder=":root { } /* script / @import engellenir */">{{ old('custom_css', $values['custom_css']) }}</textarea>
                    <p class="mt-1 text-xs text-ink-500">En fazla {{ number_format($customCssMax) }} karakter. Script ve @import temizlenir.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="kg-btn-primary">Yayınla</button>
                    <button type="submit" formaction="{{ route('admin.theme.preview') }}" class="kg-btn-secondary">Önizle (cookie)</button>
                </div>
            </form>

            <div class="kg-card space-y-4 p-6">
                <h2 class="text-sm font-semibold text-ink-900">Hazır temalar</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($presets as $key => $preset)
                        <div class="rounded-lg border border-ink-200 p-4">
                            <p class="text-sm font-semibold text-ink-900">{{ $preset['name'] }}</p>
                            <p class="mt-1 text-xs text-ink-500">{{ $preset['description'] }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.theme.preset') }}">
                                    @csrf
                                    <input type="hidden" name="preset" value="{{ $key }}">
                                    <input type="hidden" name="mode" value="preview">
                                    <button class="kg-btn-secondary px-3 py-1.5 text-xs">Önizle</button>
                                </form>
                                <form method="POST" action="{{ route('admin.theme.preset') }}">
                                    @csrf
                                    <input type="hidden" name="preset" value="{{ $key }}">
                                    <input type="hidden" name="mode" value="publish">
                                    <button class="kg-btn-primary px-3 py-1.5 text-xs">Yayınla</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="kg-card space-y-3 p-6">
                <h2 class="text-sm font-semibold text-ink-900">Yedekler</h2>
                <p class="text-xs text-ink-500">En fazla {{ $backupLimit }} yedek. Geri yüklemeden önce otomatik yedek alınır.</p>
                <form method="POST" action="{{ route('admin.theme.backup.store') }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="backup_name" maxlength="80" placeholder="Yedek adı" class="kg-field">
                    <button class="kg-btn-secondary shrink-0 px-3 py-2 text-xs">Kaydet</button>
                </form>

                <ul class="divide-y divide-ink-100">
                    @forelse ($backups as $backup)
                        <li class="flex items-start justify-between gap-2 py-3">
                            <div>
                                <p class="text-sm font-medium text-ink-900">{{ $backup['name'] }}</p>
                                <p class="text-xs text-ink-500">{{ $backup['created_at'] }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('admin.theme.backup.restore') }}"
                                      onsubmit="return confirm('Bu yedek geri yüklensin mi?')">
                                    @csrf
                                    <input type="hidden" name="backup_id" value="{{ $backup['id'] }}">
                                    <button class="text-xs font-semibold text-brand-600 hover:underline">Geri yükle</button>
                                </form>
                                <form method="POST" action="{{ route('admin.theme.backup.destroy') }}"
                                      onsubmit="return confirm('Yedek silinsin mi?')">
                                    @csrf
                                    <input type="hidden" name="backup_id" value="{{ $backup['id'] }}">
                                    <button class="text-xs font-semibold text-red-600 hover:underline">Sil</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-3 text-xs text-ink-500">Henüz yedek yok.</li>
                    @endforelse
                </ul>
            </div>

            <div class="kg-card space-y-3 p-6">
                <h2 class="text-sm font-semibold text-ink-900">Sıfırla</h2>
                <p class="text-xs text-ink-500">Koşar Grup varsayılan renk / köşe / font değerlerine döner.</p>
                <form method="POST" action="{{ route('admin.theme.reset') }}"
                      onsubmit="return confirm('Tema varsayılana dönsün mü? Mevcut ayarlar yedeklenecek.')">
                    @csrf
                    <button class="kg-btn-secondary px-3 py-2 text-xs text-red-700">Varsayılana sıfırla</button>
                </form>
            </div>
        </div>
    </div>
@endsection
