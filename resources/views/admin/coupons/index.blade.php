@extends('admin.layouts.app')

@section('title', 'Kuponlar')

@section('content')
    <x-admin.page-intro title="Kuponlar" :meta="'İndirim kodları · '.number_format($coupons->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <div class="admin-toolbar__filters"></div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.coupons.create') }}" class="kg-btn-primary">Yeni kupon</a>
        </div>
    </div>

    <x-admin.list-card title="Liste" :meta="$coupons->firstItem() ? $coupons->firstItem().'–'.$coupons->lastItem().' / '.number_format($coupons->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Kod</th>
                    <th>Tür</th>
                    <th>Tutar</th>
                    <th>Kullanım</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($coupons as $coupon)
                    <tr>
                        <td class="font-mono font-medium text-ink-900">{{ $coupon->code }}</td>
                        <td class="text-ink-600">{{ $coupon->type }}</td>
                        <td class="tabular-nums">{{ $coupon->amount }}</td>
                        <td class="tabular-nums">{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                        <td>
                            <span @class([
                                'kg-badge',
                                'bg-emerald-100 text-emerald-800' => $coupon->is_active,
                                'bg-ink-100 text-ink-600' => ! $coupon->is_active,
                            ])>
                                {{ $coupon->is_active ? 'Aktif' : 'Kapalı' }}
                            </span>
                        </td>
                        <td>
                            <div class="admin-row-actions">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="kg-btn-ghost px-2 py-1 text-xs">Düzenle</a>
                                <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="inline" data-confirm="Kupon silinecek.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="kg-btn-ghost px-2 py-1 text-xs text-red-600 hover:bg-red-50">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Kupon yok" description="İlk indirim kodunu oluşturun.">
                        <a href="{{ route('admin.coupons.create') }}" class="kg-btn-primary">Yeni kupon</a>
                    </x-admin.empty-row>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $coupons->links() }}</div>
@endsection
