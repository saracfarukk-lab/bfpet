@extends('admin.layouts.app')
@section('title', 'Müşteri hareketleri')
@section('content')
    <x-admin.page-intro title="Müşteri hareketleri" meta="Oturum, sayfa görüntüleme ve terk edilen sepet özeti" />

<div class="admin-metric-grid mb-6">
    <div class="admin-metric-card"><span class="admin-metric-card__label">Oturum</span><strong>{{ number_format($totals['sessions']) }}</strong></div>
    <div class="admin-metric-card"><span class="admin-metric-card__label">Sayfa görüntüleme</span><strong>{{ number_format($totals['views']) }}</strong></div>
    <div class="admin-metric-card"><span class="admin-metric-card__label">Arama</span><strong>{{ number_format($totals['searches']) }}</strong></div>
</div>
<div class="grid gap-6 xl:grid-cols-2">
    <section class="kg-card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-3 font-semibold">Ziyaretçiler</div>
        <table class="kg-table">
            <thead><tr><th>Ziyaretçi</th><th>Son sayfa</th><th>Görüntüleme</th><th>Son görülme</th></tr></thead>
            <tbody>
            @forelse ($sessions as $session)
                <tr>
                    <td>
                        @if ($session->customer)
                            <a href="{{ route('admin.customers.show', $session->customer) }}" class="text-brand-600 hover:underline">{{ $session->customer->fullName() }}</a>
                        @else
                            <span class="font-mono text-xs">{{ Str::limit($session->visitor_key, 12) }}</span>
                        @endif
                    </td>
                    <td class="text-xs text-ink-500">{{ Str::limit($session->last_path, 40) }}</td>
                    <td>{{ $session->page_views }}</td>
                    <td class="text-ink-500">{{ $session->last_seen_at?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-ink-500">Henüz oturum yok. Vitrin heartbeat sonrası dolacak.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $sessions->links() }}</div>
    </section>
    <section class="kg-card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-3 font-semibold">Terk edilen sepetler</div>
        <ul class="divide-y divide-ink-100">
            @forelse ($abandoned as $cart)
                <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                    <div>
                        <div>{{ $cart->customer?->fullName() ?: 'Misafir' }}</div>
                        <div class="text-xs text-ink-500">{{ $cart->items_count }} kalem · {{ $cart->last_activity_at?->diffForHumans() }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.analytics.abandoned-carts.destroy', $cart) }}" data-confirm="Silinsin mi?">
                        @csrf @method('DELETE')
                        <button class="kg-btn-danger text-xs">Sil</button>
                    </form>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-ink-500">Terk sepet yok.</li>
            @endforelse
        </ul>
        <div class="p-4">
            <a href="{{ route('admin.analytics.abandoned-carts') }}" class="text-sm text-brand-600 hover:underline">Tüm terk sepetler →</a>
        </div>
    </section>
</div>
@endsection
