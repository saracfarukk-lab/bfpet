@extends('admin.layouts.app')

@section('title', 'Entegrasyonlar')

@section('content')
    <p class="mb-6 max-w-3xl text-sm text-ink-500">
        Ödeme, bildirim ve Ortak Panel durumunu buradan izleyin. Gizli anahtarlar yalnızca sunucu ortam dosyasındadır; canlı yazma bayrakları bu ekrandan açılmaz.
    </p>

    <div class="admin-metric-grid mb-6">
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Ana sigorta</span>
            <strong class="text-base">{{ ($safety['allow_live_writes'] ?? false) ? 'Açık' : 'Kapalı' }}</strong>
            <small>Tüm dış yazmaları kontrol eder</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Ödeme canlı</span>
            <strong class="text-base">{{ ($safety['payment'] ?? false) ? 'Açık' : 'Kapalı' }}</strong>
            <small>PayTR / Nkolay gerçek tahsilat</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Bildirim canlı</span>
            <strong class="text-base">{{ ($safety['notifications'] ?? false) ? 'Açık' : 'Kapalı' }}</strong>
            <small>Mail / Telegram</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Ortak Panel canlı</span>
            <strong class="text-base">{{ ($safety['common_panel'] ?? false) ? 'Açık' : 'Kapalı' }}</strong>
            <small>panel.kosarvantilator.com</small>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="kg-card space-y-3 p-5">
            <h2 class="text-base font-semibold">Ödeme yöntemleri</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($methods as $key => $method)
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-ink-100 px-3 py-2">
                        <span>{{ $method['title'] ?? $key }}</span>
                        @if (! empty($method['enabled']))
                            <span class="kg-badge bg-emerald-100 text-emerald-800">aktif</span>
                        @else
                            <span class="kg-badge bg-ink-100 text-ink-600">kapalı</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-1 text-sm text-ink-600">
                <p>PayTR merchant: <strong>{{ $paytrMerchantId !== '' ? $paytrMerchantId : 'tanımlı değil' }}</strong>
                    · {{ $paytrConfigured ? 'yapılandırıldı' : 'eksik' }}
                    · {{ $paytrTestMode ? 'test' : 'canlı anahtar' }}</p>
                <p>Nkolay: {{ $nkolayConfigured ? 'yapılandırıldı' : 'eksik' }}
                    · {{ $nkolayTestMode ? 'test' : 'canlı' }}</p>
            </div>
            <p class="text-xs text-ink-500">Yöntem başlıkları <a class="text-brand-600 hover:underline" href="{{ route('admin.settings.edit') }}">Ayarlar</a> ekranından düzenlenebilir.</p>
        </section>

        <section class="kg-card space-y-3 p-5">
            <h2 class="text-base font-semibold">Kargo</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt>Sabit kargo ücreti</dt><dd class="font-semibold">{{ number_format($shipping['flat_rate'], 2, ',', '.') }} ₺</dd></div>
                <div class="flex justify-between gap-3"><dt>Ücretsiz kargo</dt><dd>{{ $shipping['free_enabled'] ? 'aktif' : 'kapalı' }}</dd></div>
                <div class="flex justify-between gap-3"><dt>Ücretsiz alt limit</dt><dd>{{ number_format($shipping['free_min'], 2, ',', '.') }} ₺</dd></div>
            </dl>
            <p class="mt-3 text-xs font-medium text-ink-500">Taşıyıcı etiketleri</p>
            <ul class="mt-1 flex flex-wrap gap-2">
                @foreach ($shipping['carriers'] as $label)
                    <li class="kg-badge bg-ink-100 text-ink-700">{{ $label }}</li>
                @endforeach
            </ul>
        </section>

        <section class="kg-card space-y-3 p-5">
            <h2 class="text-base font-semibold">AI / OpenAI</h2>
            <p class="text-sm text-ink-600">
                Slug, yerel meta öneri ve isteğe bağlı OpenAI içerik üretimi.
            </p>
            @can(\App\Support\Auth\Permissions::SETTINGS_MANAGE)
                <a href="{{ route('admin.integrations.ai.edit') }}" class="inline-flex text-sm text-brand-600 hover:underline">AI ayarları</a>
            @endcan
        </section>

        <section class="kg-card space-y-3 p-5">
            <h2 class="text-base font-semibold">Telegram</h2>
            <p class="text-sm text-ink-600">
                {{ $telegramEnabled ? 'Config açık' : 'Config kapalı' }} ·
                {{ $telegramConfigured ? 'token/chat tanımlı' : 'token veya chat eksik' }}
            </p>
            <p class="text-xs text-ink-500">Canlı gönderim için bildirim bayrağı + ana sigorta gerekir.</p>
        </section>

        <section class="kg-card space-y-3 p-5">
            <h2 class="text-base font-semibold">Ortak Panel</h2>
            <p class="text-sm text-ink-600">{{ $commonPanelEnabled ? 'Etkin' : 'Kapalı' }}</p>
            <p class="break-all text-xs text-ink-500">{{ $commonPanelEndpoint }}</p>
            <a href="{{ route('admin.common-panel.index') }}" class="inline-flex text-sm font-medium text-brand-600 hover:underline">Ortak Panel kuyruğuna git</a>
        </section>
    </div>
@endsection
