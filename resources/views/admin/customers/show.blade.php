@extends('admin.layouts.app')

@section('title', $customer->fullName())

@section('content')
    @php
        $typeLabels = [
            \App\Models\CustomerAddress::TYPE_BILLING => 'Fatura',
            \App\Models\CustomerAddress::TYPE_SHIPPING => 'Teslimat',
        ];
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="admin-page-intro mb-1">Müşteri 360</p>
            <h2 class="text-lg font-semibold">{{ $customer->fullName() }}</h2>
            <p class="text-sm text-ink-500">{{ $customer->contactEmail() ?? 'E-posta yok' }} · {{ $customer->phone ?: 'telefon yok' }}</p>
            @if ($customer->company_name || $customer->tax_number)
                <p class="text-sm text-ink-700" data-dealer-company>
                    {{ $customer->company_name ?: 'Firma yok' }}
                    · Vergi dairesi: {{ $customer->tax_office ?: '—' }}
                    · Vergi no: {{ $customer->tax_number ?: '—' }}
                </p>
            @endif
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="kg-badge {{ $customer->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-ink-100 text-ink-600' }}">
                    {{ $customer->is_active ? 'Aktif' : 'Pasif' }}
                </span>
                <span @class([
                    'kg-badge',
                    'bg-emerald-100 text-emerald-800' => $customer->isApproved(),
                    'bg-amber-100 text-amber-800' => $customer->isPendingApproval(),
                    'bg-red-100 text-red-700' => $customer->isRejected(),
                ])>
                    Bayi: {{ $customer->approvalLabel() }}
                </span>
                <span class="kg-badge bg-ink-100 text-ink-700">
                    {{ $customer->accepts_marketing ? 'Pazarlama izni var' : 'Pazarlama izni yok' }}
                </span>
                @foreach ($customer->groups as $group)
                    <span class="kg-badge {{ $group->badgeClasses() }}">{{ $group->name }}</span>
                @endforeach
                @if ($profile['open_orders'] > 0)
                    <span class="kg-badge bg-amber-100 text-amber-800">{{ $profile['open_orders'] }} açık sipariş</span>
                @endif
            </div>
        </div>
        @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
            <div class="flex flex-wrap gap-2">
                @unless ($customer->isApproved())
                    <form method="POST" action="{{ route('admin.customers.approve', $customer) }}">
                        @csrf
                        <button class="kg-btn-primary">Bayiyi onayla</button>
                    </form>
                @endunless
                @unless ($customer->isRejected())
                    <form method="POST" action="{{ route('admin.customers.reject', $customer) }}">
                        @csrf
                        <button class="kg-btn-secondary">{{ $customer->isApproved() ? 'Bayi onayını kaldır' : 'Başvuruyu reddet' }}</button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}">
                    @csrf
                    <button class="kg-btn-secondary">{{ $customer->is_active ? 'Pasife al' : 'Aktifleştir' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.customers.marketing', $customer) }}">
                    @csrf
                    <button class="kg-btn-secondary">
                        {{ $customer->accepts_marketing ? 'Pazarlama iznini kapat' : 'Pazarlama izni ver' }}
                    </button>
                </form>
            </div>
        @endcan
    </div>

    <div class="admin-metric-grid mb-6">
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Sipariş</span>
            <strong>{{ $profile['order_count'] }}</strong>
            <small>{{ $profile['open_orders'] }} açık · {{ $profile['paid_count'] }} ödenen</small>
        </div>
        <div class="admin-metric-card admin-metric-card--primary">
            <span class="admin-metric-card__label">LTV (ciro)</span>
            <strong>{{ number_format($profile['ltv'], 2, ',', '.') }} ₺</strong>
            <small>{{ $profile['revenue_orders'] }} gelir siparişi</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Ort. sepet (AOV)</span>
            <strong>{{ number_format($profile['aov'], 2, ',', '.') }} ₺</strong>
            <small>İşlem / tamamlanan</small>
        </div>
        <div class="admin-metric-card">
            <span class="admin-metric-card__label">Son sipariş</span>
            <strong class="text-base">{{ $profile['last_order_at']?->format('d.m.Y H:i') ?: '—' }}</strong>
            <small>Kayıt {{ $customer->created_at?->format('d.m.Y') }} · Giriş {{ $customer->last_login_at?->format('d.m.Y H:i') ?: '—' }}</small>
        </div>
    </div>

    @if ($profile['review_count'] > 0 || $profile['abandoned_carts'] > 0)
        <div class="mb-6 flex flex-wrap gap-3 text-sm">
            @if ($profile['review_count'] > 0)
                <a href="{{ route('admin.reviews.index') }}" class="kg-badge bg-ink-100 text-ink-700 hover:bg-ink-200">
                    {{ $profile['review_count'] }} yorum
                </a>
            @endif
            @if ($profile['abandoned_carts'] > 0)
                <a href="{{ route('admin.analytics.index') }}" class="kg-badge bg-amber-100 text-amber-800 hover:bg-amber-200">
                    {{ $profile['abandoned_carts'] }} terk sepet
                </a>
            @endif
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-1">
            <div class="kg-card p-5">
                <div class="admin-card-head">
                    <h3 class="admin-card-title text-base">İç not</h3>
                </div>
                @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
                    <form method="POST" action="{{ route('admin.customers.note', $customer) }}" class="mt-3 space-y-3">
                        @csrf
                        @method('PUT')
                        <label for="admin_note" class="sr-only">İç not</label>
                        <textarea id="admin_note" name="admin_note" rows="5" maxlength="5000"
                                  class="kg-field" placeholder="Operasyon notu (müşteri görmez)">{{ old('admin_note', $customer->admin_note) }}</textarea>
                        @error('admin_note') <p class="kg-error">{{ $message }}</p> @enderror
                        <button type="submit" class="kg-btn-primary">Notu kaydet</button>
                    </form>
                @else
                    <p class="mt-3 whitespace-pre-wrap text-sm text-ink-600">{{ $customer->admin_note ?: 'Not yok.' }}</p>
                @endcan
            </div>

            <div class="kg-card p-5">
                <div class="admin-card-head">
                    <h3 class="admin-card-title text-base">Cari hesap</h3>
                </div>
                <dl class="mt-3 space-y-1 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-500">Limit</dt><dd>{{ \App\Support\Storefront\Money::format($credit['limit']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-500">Tahsil edilmemiş</dt><dd>{{ \App\Support\Storefront\Money::format($credit['used']) }}</dd></div>
                    <div class="flex justify-between font-medium"><dt>Kullanılabilir</dt><dd>{{ \App\Support\Storefront\Money::format($credit['available']) }}</dd></div>
                </dl>
                @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
                    <form method="POST" action="{{ route('admin.customers.credit-limit', $customer) }}" class="mt-3 space-y-3">
                        @csrf
                        @method('PUT')
                        <label for="credit_limit" class="block text-sm text-ink-600">Cari limit (TL). 0 girilirse bayi cari hesaba yazamaz.</label>
                        <input id="credit_limit" name="credit_limit" type="number" min="0" step="0.01" class="kg-field"
                               value="{{ old('credit_limit', $customer->credit_limit) }}">
                        @error('credit_limit') <p class="kg-error">{{ $message }}</p> @enderror
                        <button type="submit" class="kg-btn-primary">Limiti kaydet</button>
                    </form>
                @endcan
            </div>

            <div class="kg-card p-5">
                <div class="admin-card-head">
                    <h3 class="admin-card-title text-base">Gruplar</h3>
                    @can(\App\Support\Auth\Permissions::CUSTOMERS_VIEW)
                        <a href="{{ route('admin.customer-groups.index') }}" class="text-xs font-medium text-brand-600 hover:underline">Yönet</a>
                    @endcan
                </div>
                @can(\App\Support\Auth\Permissions::CUSTOMERS_MANAGE)
                    <form method="POST" action="{{ route('admin.customers.groups', $customer) }}" class="mt-3 space-y-3">
                        @csrf
                        <div class="max-h-48 space-y-2 overflow-y-auto rounded-lg border border-ink-100 p-3">
                            @forelse ($groups as $group)
                                <label class="flex items-center gap-2 text-sm text-ink-700">
                                    <input type="checkbox" name="groups[]" value="{{ $group->id }}"
                                           @checked($customer->groups->contains('id', $group->id))
                                           class="h-4 w-4 rounded border-ink-300 text-brand-600">
                                    <span class="kg-badge {{ $group->badgeClasses() }}">{{ $group->name }}</span>
                                </label>
                            @empty
                                <p class="text-xs text-ink-500">Aktif grup yok.</p>
                            @endforelse
                        </div>
                        <button type="submit" class="kg-btn-secondary">Grupları kaydet</button>
                    </form>
                @else
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($customer->groups as $group)
                            <span class="kg-badge {{ $group->badgeClasses() }}">{{ $group->name }}</span>
                        @empty
                            <p class="text-xs text-ink-500">Grup atanmamış.</p>
                        @endforelse
                    </div>
                @endcan
            </div>

            <div class="kg-card p-5">
                <div class="admin-card-head">
                    <h3 class="admin-card-title text-base">Adresler</h3>
                </div>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse ($customer->addresses as $address)
                        <li class="rounded-lg border border-ink-100 p-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold tracking-wide text-ink-500 uppercase">
                                    {{ $typeLabels[$address->type] ?? $address->type }}
                                </span>
                                @if ($address->is_default)
                                    <span class="kg-badge bg-brand-50 text-brand-700">Varsayılan</span>
                                @endif
                                @if ($address->label)
                                    <span class="text-xs text-ink-500">{{ $address->label }}</span>
                                @endif
                            </div>
                            <p class="mt-1 font-medium text-ink-800">
                                {{ trim(($address->first_name ?? '').' '.($address->last_name ?? '')) ?: $customer->fullName() }}
                            </p>
                            @if ($address->company)
                                <p class="text-ink-600">{{ $address->company }}</p>
                            @endif
                            <p class="mt-1">{{ $address->address_line_1 }}</p>
                            @if ($address->address_line_2)<p>{{ $address->address_line_2 }}</p>@endif
                            <p class="text-ink-500">
                                {{ collect([$address->district, $address->city, $address->postcode])->filter()->implode(' · ') }}
                                @if ($address->country) · {{ $address->country }} @endif
                            </p>
                            @if ($address->phone)
                                <p class="mt-1 text-ink-500">{{ $address->phone }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="admin-empty">Kayıtlı adres yok.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="kg-card p-5 lg:col-span-2">
            <div class="admin-card-head">
                <h3 class="admin-card-title text-base">Siparişler</h3>
                @can(\App\Support\Auth\Permissions::ORDERS_VIEW)
                    <a href="{{ route('admin.orders.index', ['q' => $customer->email]) }}" class="text-xs font-medium text-brand-600 hover:underline">Tüm siparişler</a>
                @endcan
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Sipariş</th>
                            <th>Tarih</th>
                            <th>Kanal</th>
                            <th>Durum</th>
                            <th class="text-right">Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($profile['orders'] as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:underline">{{ $order->number }}</a>
                                </td>
                                <td class="whitespace-nowrap text-ink-600">{{ $order->placed_at?->format('d.m.Y H:i') }}</td>
                                <td class="text-ink-600">{{ $order->channelLabel() }}</td>
                                <td><span class="kg-badge {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span></td>
                                <td class="text-right tabular-nums font-medium">{{ \App\Support\Storefront\Money::format($order->grand_total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="admin-empty">Sipariş yok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($profile['first_order_at'])
                <p class="mt-3 text-xs text-ink-500">İlk sipariş: {{ $profile['first_order_at']->format('d.m.Y') }}</p>
            @endif
        </div>
    </div>
@endsection
