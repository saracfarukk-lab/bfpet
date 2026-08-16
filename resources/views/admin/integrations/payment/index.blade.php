@extends('admin.layouts.app')

@section('title', 'Ödeme entegrasyonları')

@section('content')
    <x-admin.page-intro title="Ödeme entegrasyonları" meta="PayTR ve Nkolay yapılandırması" />

    <div class="grid gap-5 lg:grid-cols-2">
        <a href="{{ route('admin.integrations.payment.paytr') }}" class="kg-card block space-y-2 p-5 hover:border-brand-500">
            <h2 class="font-semibold">PayTR</h2>
            <p class="text-sm text-ink-500">Kart / havale tahsilatı</p>
            <span class="kg-badge {{ $paytrConfigured ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $paytrConfigured ? 'yapılandırıldı' : 'eksik' }}
            </span>
            @if (! empty($methods['paytr']['enabled']))
                <span class="kg-badge bg-ink-100 text-ink-700">aktif</span>
            @endif
        </a>
        <a href="{{ route('admin.integrations.payment.nkolay') }}" class="kg-card block space-y-2 p-5 hover:border-brand-500">
            <h2 class="font-semibold">N Kolay</h2>
            <p class="text-sm text-ink-500">Alternatif ödeme sağlayıcısı</p>
            <span class="kg-badge {{ $nkolayConfigured ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $nkolayConfigured ? 'yapılandırıldı' : 'eksik' }}
            </span>
            @if (! empty($methods['nkolay']['enabled']))
                <span class="kg-badge bg-ink-100 text-ink-700">aktif</span>
            @endif
        </a>
    </div>
    <p class="mt-6 text-sm text-ink-500">Canlı tahsilat için `KOSAR_ALLOW_LIVE_WRITES` ve `KOSAR_ALLOW_PAYMENT_LIVE` bayrakları gerekir.</p>
@endsection
