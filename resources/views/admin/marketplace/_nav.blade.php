@php
    $tabs = [
        ['label' => 'Hesaplar', 'match' => ['admin.marketplace.index', 'admin.marketplace.edit']],
        ['label' => 'Kuyruk', 'match' => ['admin.marketplace.queue']],
        ['label' => 'Hazırlık', 'match' => ['admin.marketplace.readiness']],
        ['label' => 'Ürünler', 'match' => ['admin.marketplace.products', 'admin.marketplace.products.*']],
        ['label' => 'Siparişler', 'match' => ['admin.marketplace.orders']],
        ['label' => 'Eşlemeler', 'match' => ['admin.marketplace.mappings', 'admin.marketplace.mappings.*']],
        ['label' => 'Özellikler', 'match' => ['admin.marketplace.attributes', 'admin.marketplace.attributes.*']],
        ['label' => 'Lojistik', 'match' => ['admin.marketplace.logistics', 'admin.marketplace.logistics.*']],
        ['label' => 'Loglar', 'match' => ['admin.marketplace.logs']],
    ];
    $tabRoutes = [
        'Hesaplar' => 'admin.marketplace.index',
        'Kuyruk' => 'admin.marketplace.queue',
        'Hazırlık' => 'admin.marketplace.readiness',
        'Ürünler' => 'admin.marketplace.products',
        'Siparişler' => 'admin.marketplace.orders',
        'Eşlemeler' => 'admin.marketplace.mappings',
        'Özellikler' => 'admin.marketplace.attributes',
        'Lojistik' => 'admin.marketplace.logistics',
        'Loglar' => 'admin.marketplace.logs',
    ];
@endphp
@if (! $live)
    <p class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Canlı pazaryeri gönderimi kapalı. Trendyol, Hepsiburada, Pazarama, N11 ve Akakçe API’lerine istek atılmaz; kayıtlar dry-run olarak işaretlenir.
    </p>
@endif
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Pazaryeri bölümleri">
    @foreach ($tabs as $tab)
        @php $active = request()->routeIs(...$tab['match']); @endphp
        <a href="{{ route($tabRoutes[$tab['label']]) }}"
           @class([
               'rounded-lg px-3 py-1.5 text-sm',
               'bg-ink-900 text-white' => $active,
               'bg-white text-ink-700 ring-1 ring-ink-200 hover:bg-ink-50' => ! $active,
           ])>{{ $tab['label'] }}</a>
    @endforeach
</nav>
