@extends('admin.layouts.app')

@section('title', 'Sipariş '.$order->number)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold">Sipariş {{ $order->number }}</h2>
            <p class="text-sm text-ink-500">{{ $order->placed_at?->format('d.m.Y H:i') }} · {{ $order->created_via }}</p>
        </div>
        <span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
        <div class="flex flex-wrap gap-2">
            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                <a href="{{ route('admin.orders.edit', $order) }}" class="kg-btn-secondary">Düzenle</a>
                @if (in_array($order->status, [\App\Enums\OrderStatus::Processing, \App\Enums\OrderStatus::OnHold, \App\Enums\OrderStatus::Completed], true))
                    <a href="{{ route('admin.returns.create', ['order_id' => $order->id]) }}" class="kg-btn-secondary">İade aç</a>
                @endif
                <a href="{{ route('admin.orders.shipping-label', $order) }}" class="kg-btn-secondary" target="_blank">Kargo etiketi</a>
                @if ($order->payment_method === \App\Enums\PaymentMethod::OnAccount->value && ! $order->isPaid())
                    <form method="POST" action="{{ route('admin.orders.on-account-paid', $order) }}" data-confirm="Cari tahsilat alındı olarak işaretlensin mi?">
                        @csrf
                        <button class="kg-btn-primary">Cari tahsilat alındı</button>
                    </form>
                @endif
                @if ($order->status === \App\Enums\OrderStatus::Pending)
                    <form method="POST" action="{{ route('admin.orders.payment-reminder', $order) }}">
                        @csrf
                        <button class="kg-btn-secondary">Ödeme hatırlat</button>
                    </form>
                @endif
            @endcan
            @can(\App\Support\Auth\Permissions::INVOICES_MANAGE)
                <a href="{{ route('admin.orders.invoice', $order) }}" class="kg-btn-secondary">Fatura yazdır</a>
            @endcan
            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                <form method="POST" action="{{ route('admin.orders.notify', $order) }}">
                    @csrf
                    <button class="kg-btn-secondary">Bildirimi tekrar gönder</button>
                </form>
                <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Sipariş silinsin mi?">
                    @csrf
                    @method('DELETE')
                    <button class="kg-btn-danger">Sil</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="kg-card overflow-hidden">
                <table class="kg-table">
                    <thead><tr><th>Ürün</th><th>Adet</th><th>Birim</th><th>Toplam</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->name }}<div class="text-xs text-ink-500">{{ $item->sku }}</div></td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($item->unit_price) }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="kg-card space-y-3 p-5">
                    @csrf
                    @method('PUT')
                    <h3 class="font-medium">Durum</h3>
                    <select name="status" class="kg-field">
                        @foreach (\App\Enums\OrderStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($order->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <input name="note" class="kg-field" placeholder="Not (isteğe bağlı)">
                    @error('status')<p class="kg-error">{{ $message }}</p>@enderror
                    <button class="kg-btn-primary">Güncelle</button>
                </form>

                <form method="POST" action="{{ route('admin.orders.notes.store', $order) }}" class="kg-card space-y-3 p-5">
                    @csrf
                    <h3 class="font-medium">Not ekle</h3>
                    <textarea name="body" rows="3" class="kg-field h-24" required></textarea>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="is_customer_visible" value="1"> Müşteri görsün
                    </label>
                    <button class="kg-btn-secondary">Not kaydet</button>
                </form>
            @endcan

            @can(\App\Support\Auth\Permissions::SHIPMENTS_MANAGE)
                <div class="kg-card space-y-3 p-5">
                    <h3 class="font-medium">Taşıyıcı (plan / gönder / sync)</h3>
                    @if (session('error'))
                        <p class="text-sm text-red-600">{{ session('error') }}</p>
                    @endif
                    @if ($order->shipments->isNotEmpty())
                        <ul class="space-y-3 text-sm text-ink-600">
                            @foreach ($order->shipments as $shipment)
                                <li class="rounded-lg border border-ink-100 p-3">
                                    <div>
                                        {{ config('kosar.shipping.carriers.'.$shipment->carrier, $shipment->carrier) }}
                                        · {{ $shipment->status }}
                                        @if ($shipment->tracking_number)
                                            · {{ $shipment->tracking_number }}
                                        @endif
                                        @if (data_get($shipment->meta, 'dry_run'))
                                            <span class="kg-badge bg-amber-100 text-amber-800">dry-run</span>
                                        @endif
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @if ($shipment->status === 'planned')
                                            <form method="POST" action="{{ route('admin.orders.shipments.dispatch', [$order, $shipment]) }}">
                                                @csrf
                                                <button class="text-xs font-semibold text-brand-600 underline">Gönder</button>
                                            </form>
                                        @endif
                                        @if ($shipment->tracking_number)
                                            <form method="POST" action="{{ route('admin.orders.shipments.sync', [$order, $shipment]) }}">
                                                @csrf
                                                <button class="text-xs font-semibold text-brand-600 underline">Sync</button>
                                            </form>
                                        @endif
                                        @if ($shipment->label_path)
                                            <a href="{{ route('admin.orders.shipments.label', [$order, $shipment]) }}"
                                               class="text-xs font-semibold text-brand-600 underline">Etiket</a>
                                        @endif
                                        @if ($shipment->tracking_url)
                                            <a href="{{ $shipment->tracking_url }}" class="text-xs text-brand-600 underline" target="_blank" rel="noopener">Takip</a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <form method="POST" action="{{ route('admin.orders.shipments.plan', $order) }}" class="flex flex-wrap gap-2">
                        @csrf
                        <select name="carrier" class="kg-field max-w-[10rem]">
                            <option value="dhl">DHL</option>
                            <option value="manual">Manuel</option>
                        </select>
                        <button class="kg-btn-secondary px-3 py-2 text-xs">Plan oluştur</button>
                    </form>
                </div>

                <form method="POST" action="{{ route('admin.orders.shipments.store', $order) }}" class="kg-card space-y-3 p-5">
                    @csrf
                    <h3 class="font-medium">Manuel takip kaydı</h3>
                    <select name="carrier" class="kg-field" required>
                        @foreach (config('kosar.shipping.carriers') as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input name="tracking_number" class="kg-field" placeholder="Takip numarası" required>
                    <input name="tracking_url" class="kg-field" placeholder="Takip URL (isteğe bağlı)">
                    <button class="kg-btn-secondary">Kargo kaydet</button>
                </form>
            @endcan

            <div class="kg-card p-5">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 class="font-medium">İadeler</h3>
                    @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                        @if (in_array($order->status, [\App\Enums\OrderStatus::Processing, \App\Enums\OrderStatus::OnHold, \App\Enums\OrderStatus::Completed], true))
                            <a href="{{ route('admin.returns.create', ['order_id' => $order->id]) }}" class="text-sm text-brand-600 hover:underline">İade aç</a>
                        @endif
                    @endcan
                </div>
                @if ($order->returns->isEmpty())
                    <p class="text-sm text-ink-500">İade kaydı yok.</p>
                @else
                    <ul class="space-y-2 text-sm text-ink-600">
                        @foreach ($order->returns as $rma)
                            <li class="flex flex-wrap items-center justify-between gap-2">
                                <a href="{{ route('admin.returns.show', $rma) }}" class="font-medium text-brand-600 hover:underline">{{ $rma->number }}</a>
                                <span class="kg-badge {{ $rma->status->badgeClasses() }}">{{ $rma->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="kg-card p-5">
                <h3 class="font-medium">Geçmiş</h3>
                <ul class="mt-3 space-y-2 text-sm text-ink-600">
                    @foreach ($order->statusHistory as $row)
                        <li>{{ $row->created_at?->format('d.m.Y H:i') }} · {{ $row->from_status?->label() ?? '—' }} → {{ $row->to_status->label() }}</li>
                    @endforeach
                    @foreach ($order->notes as $note)
                        <li>{{ $note->created_at?->format('d.m.Y H:i') }} · {{ $note->body }}</li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="kg-card p-5 text-sm">
                <h3 class="font-medium">Tutar</h3>
                <dl class="mt-3 space-y-1">
                    <div class="flex justify-between"><dt>Ara toplam</dt><dd>{{ \App\Support\Storefront\Money::format($order->items_subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt>İndirim</dt><dd>{{ \App\Support\Storefront\Money::format($order->discount_total) }}</dd></div>
                    <div class="flex justify-between"><dt>Kargo</dt><dd>{{ \App\Support\Storefront\Money::format($order->shipping_total) }}</dd></div>
                    <div class="flex justify-between font-semibold"><dt>Toplam</dt><dd>{{ \App\Support\Storefront\Money::format($order->grand_total) }}</dd></div>
                </dl>
                <p class="mt-3 text-ink-500">{{ $order->payment_method_title }} · {{ $order->shipping_method_title }}</p>
                @if ($order->payments->isNotEmpty())
                    <ul class="mt-3 space-y-1 text-xs text-ink-500">
                        @foreach ($order->payments as $payment)
                            <li>{{ $payment->gateway }} · {{ $payment->status->label() }}{{ $payment->was_dry_run ? ' · dry-run' : '' }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="kg-card p-5 text-sm">
                <h3 class="font-medium">Fatura adresi</h3>
                <p class="mt-2">{{ $order->customerName() }}</p>
                <p>{{ $order->billing_address['address_line_1'] ?? '' }}</p>
                <p>{{ $order->billing_address['city'] ?? '' }}</p>
                <p>{{ $order->billing_address['phone'] ?? '' }}</p>
                <p>{{ $order->billing_address['email'] ?? '' }}</p>
            </div>
            @if ($order->is_corporate)
                <div class="kg-card p-5 text-sm">
                    <h3 class="font-medium">Kurumsal fatura</h3>
                    <p class="mt-2">{{ $order->company_title }}</p>
                    <p>{{ $order->tax_office }} · {{ $order->tax_number }}</p>
                </div>
            @endif
            <div class="kg-card p-5 text-sm">
                <h3 class="font-medium">Ortak Panel</h3>
                @php($dispatch = $order->commonPanelDispatch)
                @if ($dispatch)
                    <p class="mt-2">
                        <span class="kg-badge {{ $dispatch->status->badgeClasses() }}">{{ $dispatch->status->label() }}</span>
                        @if ($dispatch->was_dry_run)
                            <span class="text-ink-500">dry-run</span>
                        @endif
                    </p>
                    @if ($dispatch->remote_id)
                        <p class="mt-2 font-mono text-xs">Panel ID: {{ $dispatch->remote_id }}</p>
                    @endif
                    @if ($dispatch->sent_at)
                        <p class="mt-1 text-ink-500">{{ $dispatch->sent_at->format('d.m.Y H:i') }}</p>
                    @endif
                    @if ($dispatch->last_error)
                        <p class="mt-2 text-red-700">{{ $dispatch->last_error }}</p>
                    @endif
                @else
                    <p class="mt-2 text-ink-500">Henüz kuyruğa alınmadı.</p>
                @endif
                @can(\App\Support\Auth\Permissions::COMMON_PANEL_MANAGE)
                    <form method="POST" action="{{ route('admin.orders.common-panel', $order) }}" class="mt-3">
                        @csrf
                        <button class="kg-btn-secondary">Panele gönder</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
@endsection
