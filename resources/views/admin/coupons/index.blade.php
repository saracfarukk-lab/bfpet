@extends('admin.layouts.app')

@section('title', 'Kuponlar')

@section('content')
    <div class="mb-5 flex justify-end">
        <a href="{{ route('admin.coupons.create') }}" class="kg-btn-primary">Yeni kupon</a>
    </div>
    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead><tr><th>Kod</th><th>Tür</th><th>Tutar</th><th>Kullanım</th><th>Durum</th><th></th></tr></thead>
            <tbody>
                @forelse ($coupons as $coupon)
                    <tr>
                        <td class="font-mono">{{ $coupon->code }}</td>
                        <td>{{ $coupon->type }}</td>
                        <td>{{ $coupon->amount }}</td>
                        <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                        <td>{{ $coupon->is_active ? 'Aktif' : 'Kapalı' }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="text-sm text-brand-600 hover:underline">Düzenle</a>
                            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="inline" data-confirm="Kupon silinecek.">
                                @csrf
                                @method('DELETE')
                                <button class="ml-3 text-sm text-red-600 hover:underline">Sil</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-500">Kupon yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $coupons->links() }}</div>
@endsection
