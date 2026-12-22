@extends('admin.layouts.app')

@section('title', 'Müşteriler')

@section('content')
    <x-admin.page-intro title="Müşteri hesapları" :meta="'Müşteri 360 · '.number_format($customers->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Ad, e-posta, telefon">
            </div>
            <div>
                <label class="kg-label text-xs">Grup</label>
                <select name="group" class="kg-field">
                    <option value="">Tümü</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected((int) request('group') === $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label text-xs">Bayi onayı</label>
                <select name="approval" class="kg-field">
                    <option value="">Tümü</option>
                    @foreach (\App\Models\Customer::APPROVAL_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(request('approval') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="kg-btn-secondary">Ara</button>
            @if (request()->filled('q') || request()->filled('group') || request()->filled('approval'))
                <a href="{{ route('admin.customers.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
        <div class="admin-toolbar__actions">
            @if ($pendingCount > 0)
                <a href="{{ route('admin.customers.index', ['approval' => 'pending']) }}" class="kg-btn-primary">
                    Onay bekleyen bayiler ({{ $pendingCount }})
                </a>
            @endif
            @can(\App\Support\Auth\Permissions::CUSTOMERS_VIEW)
                <a href="{{ route('admin.customer-groups.index') }}" class="kg-btn-secondary">Gruplar</a>
                <a href="{{ route('admin.customers.export', request()->query()) }}" class="kg-btn-secondary">CSV dışa aktar</a>
            @endcan
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$customers->firstItem() ? $customers->firstItem().'–'.$customers->lastItem().' / '.number_format($customers->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Müşteri</th>
                    <th>Firma</th>
                    <th>E-posta</th>
                    <th>Grup</th>
                    <th>Sipariş</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td class="font-medium text-ink-900">{{ $customer->fullName() }}</td>
                        <td class="text-ink-600">
                            {{ $customer->company_name ?: '—' }}
                            @if ($customer->tax_number)
                                <span class="block text-xs text-ink-400">{{ $customer->tax_office }} · {{ $customer->tax_number }}</span>
                            @endif
                        </td>
                        <td class="text-ink-600">{{ $customer->contactEmail() ?? 'E-posta yok' }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @forelse ($customer->groups as $group)
                                    <span class="kg-badge {{ $group->badgeClasses() }}">{{ $group->name }}</span>
                                @empty
                                    <span class="text-xs text-ink-400">—</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="tabular-nums">{{ $customer->orders_count }}</td>
                        <td>
                            <span @class([
                                'kg-badge',
                                'bg-emerald-100 text-emerald-800' => $customer->is_active,
                                'bg-ink-100 text-ink-600' => ! $customer->is_active,
                            ])>
                                {{ $customer->is_active ? 'Aktif' : 'Pasif' }}
                            </span>
                            @unless ($customer->isApproved())
                                <span @class([
                                    'kg-badge',
                                    'bg-amber-100 text-amber-800' => $customer->isPendingApproval(),
                                    'bg-red-100 text-red-700' => $customer->isRejected(),
                                ])>{{ $customer->approvalLabel() }}</span>
                            @endunless
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="kg-btn-ghost px-2 py-1 text-xs">Aç</a>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="7" title="Müşteri yok" description="Filtreleri temizleyin veya yeni sipariş bekleyin.">
                        @if (request()->filled('q') || request()->filled('group'))
                            <a href="{{ route('admin.customers.index') }}" class="kg-btn-secondary">Filtreleri temizle</a>
                        @endif
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
