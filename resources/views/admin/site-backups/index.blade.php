@extends('admin.layouts.app')

@section('title', 'Site yedekleri')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-ink-900">Site yedekleri</h1>
        <p class="mt-1 text-sm text-ink-500">
            MySQL dump + <code class="text-xs">storage/app/public</code> arşivi.
            İsteğe bağlı olarak medya (<code class="text-xs">wp-content/uploads</code>) dahil edilir.
            Yalnızca süper yönetici.
        </p>
        <p class="mt-1 text-xs text-ink-400">Klasör: {{ $backupDirectory }}</p>
    </div>

    @if (session('error'))
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <div class="mb-6 grid gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.site-backups.store') }}" class="kg-card space-y-4 p-6"
              onsubmit="return confirm('Yeni site yedeği oluşturulsun mu?')">
            @csrf
            <h2 class="text-sm font-semibold text-ink-900">Yeni yedek</h2>
            <div>
                <label class="kg-label" for="backup_name">Yedek adı (opsiyonel)</label>
                <input id="backup_name" type="text" name="backup_name" maxlength="80" class="kg-field" placeholder="ornek-oncesi">
            </div>
            <label class="flex items-start gap-2 text-sm text-ink-700">
                <input type="checkbox" name="include_media" value="1" class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600">
                <span>Medya klasörünü de dahil et (büyük olabilir; en fazla 5000 dosya)</span>
            </label>
            <label class="flex items-start gap-2 text-sm text-ink-700">
                <input type="checkbox" name="confirm_create" value="1" required class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600">
                <span>Bu işlemi onaylıyorum</span>
            </label>
            <button class="kg-btn-primary">Yedek oluştur</button>
        </form>

        <form method="POST" action="{{ route('admin.site-backups.upload') }}" enctype="multipart/form-data"
              class="kg-card space-y-4 p-6">
            @csrf
            <h2 class="text-sm font-semibold text-ink-900">Yedek yükle</h2>
            <p class="text-xs text-ink-500">Geçerli Koşar Grup site yedeği (.zip). Yükleme geri yükleme değildir.</p>
            <input type="file" name="backup_file" accept=".zip,application/zip" required class="kg-field">
            <button class="kg-btn-secondary">Zip yükle</button>
        </form>
    </div>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
            <tr>
                <th>Dosya</th>
                <th>Boyut</th>
                <th>Tarih</th>
                <th>İçerik</th>
                <th class="text-right">İşlem</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($backups as $backup)
                @php
                    $manifest = $backup['manifest'] ?? [];
                    $dbOk = ($manifest['database']['entry'] ?? null) !== null;
                    $storageCount = (int) ($manifest['storage']['file_count'] ?? 0);
                    $mediaCount = (int) ($manifest['media']['file_count'] ?? 0);
                @endphp
                <tr>
                    <td class="font-mono text-xs">{{ $backup['name'] }}</td>
                    <td>{{ number_format($backup['size'] / 1024, 1) }} KB</td>
                    <td>{{ $backup['created_at'] }}</td>
                    <td class="text-xs text-ink-500">
                        @if ($dbOk) DB @else — @endif
                        · storage {{ $storageCount }}
                        @if ($mediaCount > 0) · media {{ $mediaCount }} @endif
                    </td>
                    <td class="space-y-2 text-right">
                        <a href="{{ route('admin.site-backups.download', ['file' => $backup['name']]) }}"
                           class="block text-sm text-brand-600 hover:underline">İndir</a>

                        <form method="POST" action="{{ route('admin.site-backups.restore') }}" class="space-y-1 rounded-lg border border-amber-200 bg-amber-50 p-2 text-left"
                              onsubmit="return confirm('DİKKAT: Veritabanı ve dosyalar geri yüklenecek. Devam?')">
                            @csrf
                            <input type="hidden" name="file" value="{{ $backup['name'] }}">
                            <label class="flex items-center gap-2 text-xs text-amber-950">
                                <input type="checkbox" name="confirm_restore" value="1" required class="h-3.5 w-3.5">
                                Geri yüklemeyi onayla
                            </label>
                            <input type="text" name="confirm_phrase" required placeholder="GERI YUKLE yazın"
                                   class="kg-field text-xs" autocomplete="off">
                            <button class="text-xs font-semibold text-amber-900 underline">Geri yükle</button>
                        </form>

                        <form method="POST" action="{{ route('admin.site-backups.destroy') }}"
                              onsubmit="return confirm('Yedek silinsin mi?')">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="file" value="{{ $backup['name'] }}">
                            <label class="sr-only"><input type="checkbox" name="confirm_delete" value="1" checked></label>
                            <button class="text-sm text-red-600 hover:underline">Sil</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-ink-500">Yedek yok.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
