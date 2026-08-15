@extends('admin.layouts.app')

@section('title', 'Site hızı')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-ink-900">Site hızı (PageSpeed)</h1>
        <p class="mt-1 text-sm text-ink-500">
            Google PageSpeed Insights API. Anahtar: {{ $configured ? 'tanımlı' : 'eksik (PAGESPEED_API_KEY)' }}.
            Ölçüm tabanı: <code class="text-xs">{{ $auditBaseUrl }}</code>
        </p>
        @unless ($canReachFromGoogle)
            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Google localhost’a erişemez. <code class="text-xs">PAGESPEED_AUDIT_BASE_URL=https://kosargrup.com</code> kullanın.
            </p>
        @endunless
    </div>

    @if (session('error'))
        <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <form method="POST" action="{{ route('admin.performance.pagespeed.run') }}" class="kg-card mb-6 max-w-2xl space-y-4 p-6">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="kg-label" for="page_key">Hedef sayfa</label>
                <select id="page_key" name="page_key" class="kg-field">
                    <option value="">Tüm varsayılanlar</option>
                    @foreach ($targets as $target)
                        <option value="{{ $target['key'] }}">{{ $target['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label" for="strategy">Strateji</label>
                <select id="strategy" name="strategy" class="kg-field">
                    <option value="both">Mobil + masaüstü</option>
                    <option value="mobile">Mobil</option>
                    <option value="desktop">Masaüstü</option>
                </select>
            </div>
        </div>
        <div>
            <label class="kg-label" for="url">Özel URL (opsiyonel)</label>
            <input id="url" type="url" name="url" value="{{ old('url') }}" class="kg-field" placeholder="https://kosargrup.com/urun/...">
        </div>
        <button class="kg-btn-primary" @disabled(! $configured)>Ölç</button>
    </form>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        @foreach ($targets as $target)
            <div class="kg-card space-y-3 p-5">
                <p class="text-sm font-semibold text-ink-900">{{ $target['label'] }}</p>
                <p class="truncate text-xs text-ink-500">{{ $target['url'] }}</p>
                @foreach (['mobile' => 'Mobil', 'desktop' => 'Masaüstü'] as $strategy => $label)
                    @php $audit = $latest[$target['key']][$strategy] ?? null; @endphp
                    <div class="rounded-lg border border-ink-100 px-3 py-2 text-sm">
                        <div class="flex items-center justify-between">
                            <span>{{ $label }}</span>
                            <span class="font-semibold">
                                @if ($audit?->error_message)
                                    —
                                @else
                                    {{ $audit?->performance_score ?? '—' }}
                                @endif
                            </span>
                        </div>
                        @if ($audit && ! $audit->error_message)
                            <p class="mt-1 text-xs text-ink-500">
                                LCP {{ $audit->lcp_ms ?? '—' }}ms · FCP {{ $audit->fcp_ms ?? '—' }}ms · CLS {{ $audit->cls ?? '—' }}
                            </p>
                        @elseif ($audit?->error_message)
                            <p class="mt-1 text-xs text-red-600">{{ $audit->error_message }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="kg-card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-3 text-sm font-semibold">Son ölçümler</div>
        <table class="kg-table">
            <thead>
            <tr>
                <th>Sayfa</th>
                <th>Strateji</th>
                <th>Skor</th>
                <th>LCP</th>
                <th>Tarih</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($history as $row)
                <tr>
                    <td class="text-sm">{{ $row->label }}</td>
                    <td>{{ $row->strategy }}</td>
                    <td>{{ $row->error_message ? 'Hata' : ($row->performance_score ?? '—') }}</td>
                    <td>{{ $row->lcp_ms ? $row->lcp_ms.' ms' : '—' }}</td>
                    <td class="text-xs text-ink-500">{{ optional($row->measured_at)->format('d.m.Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-ink-500">Henüz ölçüm yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
