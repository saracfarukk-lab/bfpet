@extends('admin.layouts.app')

@section('title', 'Görsel optimizasyonu')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-ink-900">Görsel optimizasyonu</h1>
        <p class="mt-1 text-sm text-ink-500">
            Medya görsellerinden WebP türev üretir (orijinal dosya/URL korunur).
            Uzun kenar {{ \App\Services\Performance\MediaImageOptimizer::MAX_EDGE }}px üstü yeniden boyutlandırılır.
        </p>
    </div>

    @if (session('error'))
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="kg-card p-4"><p class="text-xs text-ink-500">Görsel</p><p class="text-2xl font-semibold">{{ $stats['total_images'] }}</p></div>
        <div class="kg-card p-4"><p class="text-xs text-ink-500">WebP hazır</p><p class="text-2xl font-semibold text-emerald-700">{{ $stats['ready'] }}</p></div>
        <div class="kg-card p-4"><p class="text-xs text-ink-500">Bekleyen</p><p class="text-2xl font-semibold text-amber-700">{{ $stats['pending'] }}</p></div>
        <div class="kg-card p-4"><p class="text-xs text-ink-500">GD WebP</p><p class="text-2xl font-semibold">{{ $stats['webp_supported'] ? 'Var' : 'Yok' }}</p></div>
    </div>

    <form method="POST" action="{{ route('admin.performance.images.optimize') }}" class="mb-6 flex flex-wrap items-center gap-3"
          onsubmit="return confirm('Bir tur WebP üretimi başlatılsın mı? (en fazla {{ \App\Services\Performance\MediaImageOptimizer::BATCH_SIZE }} görsel)')">
        @csrf
        <label class="flex items-center gap-2 text-sm text-ink-700">
            <input type="checkbox" name="confirm" value="1" required class="h-4 w-4 rounded border-ink-300 text-brand-600">
            Onaylıyorum
        </label>
        <button class="kg-btn-primary" @disabled(! $stats['webp_supported'])>Optimizasyon kuyruğunu çalıştır</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Dosya</th>
                <th>Mime</th>
                <th>Boyut</th>
                <th>WebP</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($media as $item)
                <tr>
                    <td>{{ $item->id }}</td>
                    <td class="max-w-xs truncate text-sm">{{ $item->filename ?? $item->path }}</td>
                    <td>{{ $item->mime_type ?? '—' }}</td>
                    <td>{{ $item->humanSize() }}</td>
                    <td>
                        @if (! empty($item->sizes['webp']))
                            <span class="kg-badge bg-emerald-100 text-emerald-800">Hazır</span>
                        @else
                            <span class="kg-badge bg-ink-100 text-ink-600">Bekliyor</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-ink-500">Görsel yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $media->links() }}</div>
@endsection
