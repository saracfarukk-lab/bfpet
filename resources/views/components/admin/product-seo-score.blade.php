@props([
    'score' => null,
])

@php
    $data = $score ?? ['score' => 0, 'grade' => 'Zayıf', 'tone' => 'bad', 'checks' => []];
    $tone = $data['tone'] ?? 'bad';
@endphp

<div class="kg-card sticky top-24 space-y-4 p-5" data-product-seo-score aria-live="polite">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-ink-900">SEO puanı</p>
            <p class="mt-0.5 text-xs text-ink-500">Panel tamamlama göstergesi (Google skoru değil)</p>
        </div>
        <div class="admin-seo-score__ring admin-seo-score__ring--{{ $tone }}" data-seo-score-ring>
            <strong data-seo-score-value>{{ (int) ($data['score'] ?? 0) }}</strong>
        </div>
    </div>

    <p class="text-sm font-medium text-ink-700">
        Durum: <span data-seo-score-grade>{{ $data['grade'] ?? 'Zayıf' }}</span>
    </p>

    <ul class="space-y-2" data-seo-score-list>
        @foreach ($data['checks'] ?? [] as $check)
            <li class="admin-seo-check {{ ($check['ok'] ?? false) ? 'is-ok' : 'is-miss' }}" data-seo-check="{{ $check['id'] }}">
                <span class="admin-seo-check__mark" aria-hidden="true">{{ ($check['ok'] ?? false) ? '✓' : '!' }}</span>
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-ink-800">{{ $check['label'] }}</span>
                    <span class="block text-xs text-ink-500" data-seo-check-hint>{{ $check['hint'] }}</span>
                </span>
            </li>
        @endforeach
    </ul>
</div>
